<?php
final class ChatController
{
    public function history(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $conversation = ChatConversation::current();
        echo json_encode(['messages'=>ChatConversation::history($conversation),'conversation'=>ChatConversation::status($conversation)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function connectStaff(): void
    {
        verify_csrf(); header('Content-Type: application/json; charset=utf-8');
        $conversation = ChatConversation::current();
        if (in_array($conversation['status'], ['waiting','active'], true)) { echo json_encode(ChatConversation::status($conversation), JSON_UNESCAPED_UNICODE); return; }
        $pdo = db(); $pdo->beginTransaction();
        try {
            $staff = $pdo->query("SELECT u.id FROM users u WHERE u.role IN ('staff','admin') AND u.is_active=1 AND u.staff_last_seen>=DATE_SUB(NOW(),INTERVAL 35 SECOND) AND NOT EXISTS (SELECT 1 FROM chat_conversations c WHERE c.assigned_staff_id=u.id AND c.status='active') ORDER BY (u.role='admin'),u.id LIMIT 1 FOR UPDATE")->fetchColumn();
            $status = $staff ? 'active' : 'waiting';
            $pdo->prepare('UPDATE chat_conversations SET status=?,assigned_staff_id=? WHERE id=?')->execute([$status, $staff ?: null, $conversation['id']]);
            $pdo->commit();
            $staffName = null;
            if ($staff) {
                $nameQuery = $pdo->prepare('SELECT name FROM users WHERE id=?');
                $nameQuery->execute([(int)$staff]);
                $staffName = $nameQuery->fetchColumn() ?: 'nhân viên tư vấn';
            }
            ChatConversation::add((int)$conversation['id'], 'system', null, $staff ? 'Đã kết nối với nhân viên tư vấn.' : 'Đang chờ nhân viên tư vấn. Bạn vẫn có thể gửi tin nhắn tại đây.');
            echo json_encode(['status'=>$status,'staff_name'=>$staffName], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            http_response_code(500); echo json_encode(['error'=>'Chưa thể kết nối nhân viên. Vui lòng thử lại.'], JSON_UNESCAPED_UNICODE);
        }
    }

    public function poll(): void
    {
        header('Content-Type: application/json; charset=utf-8'); $conversation = ChatConversation::current();
        echo json_encode(['messages'=>ChatConversation::history($conversation),'conversation'=>ChatConversation::status($conversation)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function ask(): void
    {
        verify_csrf();
        header('Content-Type: application/json; charset=utf-8');
        $rawQuestion = $_POST['message'] ?? '';
        $question = is_string($rawQuestion) ? trim($rawQuestion) : '';
        if ($question === '' || mb_strlen($question) > 600) {
            $this->respond(422, ['reply' => 'Bạn hãy nhập câu hỏi tối đa 600 ký tự.']);
        }
        $conversation = ChatConversation::current();
        if ($this->isSensitiveRequest($question)) {
            $reply = 'Mình chỉ tư vấn thông tin xe và phụ tùng công khai. Tin nhắn có thông tin riêng tư đã được ẩn và không chuyển cho nhân viên.';
            ChatConversation::add((int)$conversation['id'], 'customer', (int)(current_user()['id'] ?? 0) ?: null, '[Tin nhắn riêng tư đã được ẩn]');
            ChatConversation::add((int)$conversation['id'], 'system', null, 'Một tin nhắn riêng tư đã được ẩn để bảo vệ khách hàng.');
            ChatConversation::add((int)$conversation['id'], 'bot', null, $reply);
            $this->respond(200, ['reply'=>$reply]);
        }
        if (in_array($conversation['status'], ['waiting','active'], true)) {
            ChatConversation::add((int)$conversation['id'], 'customer', (int)(current_user()['id'] ?? 0) ?: null, $question);
            $reply = $conversation['status'] === 'active' ? 'Tin nhắn đã được gửi cho nhân viên tư vấn.' : 'Tin nhắn đã được ghi nhận. Nhân viên sẽ trả lời ngay khi sẵn sàng.';
            ChatConversation::add((int)$conversation['id'], 'system', null, $reply);
            $this->respond(200, ['reply'=>$reply,'mode'=>'human','conversation'=>ChatConversation::status($conversation)]);
        }
        if ($this->isSensitiveRequest($question)) {
            ChatConversation::add((int)$conversation['id'], 'customer', (int)(current_user()['id'] ?? 0) ?: null, $question);
            $this->respond(200, ['reply' => 'Mình chỉ hỗ trợ thông tin xe và phụ tùng công khai. Mình không có quyền truy cập hoặc cung cấp tài khoản, mật khẩu, đơn hàng hay dữ liệu riêng tư.']);
        }

        $now = time();
        $rateHistory = is_array($_SESSION['_chat_rate'] ?? null) ? $_SESSION['_chat_rate'] : [];
        $requests = array_values(array_filter($rateHistory, fn($stamp) => (int)$stamp > $now - 60));
        if (count($requests) >= 12) {
            $_SESSION['_chat_rate'] = $requests;
            $this->respond(429, ['reply' => 'Bạn gửi hơi nhanh. Vui lòng đợi một phút rồi hỏi tiếp.']);
        }
        $requests[] = $now;
        $_SESSION['_chat_rate'] = $requests;

        foreach ($this->repairGuidance() as $case) {
            foreach ($case['triggers'] as $trigger) {
                if (!str_contains(mb_strtolower($question), $trigger)) continue;
                $reply = $case['answer'] . "\n\n" . $case['action'];
                ChatConversation::add((int)$conversation['id'], 'customer', (int)(current_user()['id'] ?? 0) ?: null, $question);
                ChatConversation::add((int)$conversation['id'], 'bot', null, $reply, ['mode'=>'repair_guidance','urgency'=>$case['urgency'],'symptom'=>$case['symptom']]);
                $this->respond(200, ['reply'=>$reply,'cars'=>[],'parts'=>[],'mode'=>'repair_guidance']);
            }
        }

        // Never pass the authenticated session, account, order or prior chat history to Gemini.
        $catalog = $this->publicCatalog();
        $result = GeminiAdvisor::answer($question, $catalog['context']);
        $mode = $result ? 'ai' : 'catalog';
        if (!$result) $result = $this->catalogFallback($question, $catalog);
        $budget = $this->priceLimit($question);
        if ($budget !== null && str_contains(mb_strtolower($question), 'xe')) {
            $eligibleIds = array_column(array_filter($catalog['cars'], static fn($car) => (int)$car['price'] <= $budget), 'id');
            $result['car_ids'] = array_values(array_intersect($result['car_ids'] ?? [], $eligibleIds));
            $result['part_ids'] = [];
            if ($mode === 'ai' && !$result['car_ids']) $result['answer'] = 'Hiện chưa có xe trong catalog đáp ứng mức giá không quá ' . money($budget) . '.';
        }

        $carsById = array_column($catalog['cars'], null, 'id');
        $partsById = array_column($catalog['parts'], null, 'id');
        $cars = [];
        foreach (array_intersect_key($carsById, array_flip($result['car_ids'] ?? [])) as $car) {
            $cars[] = ['name'=>$car['name'],'brand'=>$car['brand'],'body_type'=>$car['body_type'],'price'=>money($car['price']),'image'=>media_url($car['image_url']),'url'=>url('car?id='.$car['id'])];
        }
        $parts = [];
        foreach (array_intersect_key($partsById, array_flip($result['part_ids'] ?? [])) as $part) {
            $parts[] = ['name'=>$part['name'],'fitment'=>$part['vehicle_brand'].' '.$part['vehicle_model'],'price'=>money($part['price']),'image'=>media_url($part['image_url']),'url'=>url('part?id='.$part['id'])];
        }
        $reply = (string)$result['answer'];
        ChatConversation::add((int)$conversation['id'], 'customer', (int)(current_user()['id'] ?? 0) ?: null, $question);
        ChatConversation::add((int)$conversation['id'], 'bot', null, $reply, ['cars'=>$cars,'parts'=>$parts,'mode'=>$mode]);
        $this->respond(200, ['reply'=>$reply,'cars'=>$cars,'parts'=>$parts,'mode'=>$mode]);
    }

    private function publicCatalog(): array
    {
        $cars = array_map(static fn($car) => [
            'id'=>(int)$car['id'],'brand'=>$car['brand'],'name'=>$car['name'],'model'=>$car['model'],'trim'=>$car['trim_name'],
            'year'=>(int)$car['year'],'body_type'=>$car['body_type'],'price'=>(int)$car['price'],'stock'=>(int)$car['stock'],'seats'=>(int)$car['seat_count'],
            'fuel'=>$car['fuel_type'],'engine'=>$car['engine'],'transmission'=>$car['transmission'],'drivetrain'=>$car['drivetrain'],
            'colors'=>$car['color_options']??'','description'=>mb_substr(strip_tags((string)$car['description']),0,700),
            'safety'=>mb_substr(strip_tags((string)$car['safety_features']),0,400),'image_url'=>$car['image_url'],
        ], Car::all());
        $parts = db()->query('SELECT id,sku,category,name,brand,vehicle_brand,vehicle_model,year_from,year_to,price,stock,image_url,description FROM parts WHERE is_active=1 ORDER BY vehicle_brand,vehicle_model,category,name')->fetchAll();
        $parts = array_map(static fn($part) => [
            'id'=>(int)$part['id'],'sku'=>$part['sku'],'category'=>$part['category'],'name'=>$part['name'],'brand'=>$part['brand'],
            'vehicle_brand'=>$part['vehicle_brand'],'vehicle_model'=>$part['vehicle_model'],'years'=>(int)$part['year_from'].'-'.$part['year_to'],
            'price'=>(int)$part['price'],'stock'=>(int)$part['stock'],'description'=>mb_substr(strip_tags((string)$part['description']),0,350),'image_url'=>$part['image_url'],
        ], $parts);
        $today = date('Y-m-d');
        $promotions = db()->prepare('SELECT title,description,starts_at,ends_at FROM promotions WHERE is_active=1 AND starts_at<=? AND ends_at>=? ORDER BY starts_at');
        $promotions->execute([$today,$today]);
        $services = db()->query('SELECT title,description FROM services ORDER BY id')->fetchAll();
        $settings = db()->query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('hotline','email','address','zalo','website')")->fetchAll(PDO::FETCH_KEY_PAIR);
        $context = ['cars'=>$cars,'parts'=>$parts,'promotions'=>$promotions->fetchAll(),'services'=>$services,'public_showroom_contact'=>$settings,'repair_guidance'=>$this->repairGuidance()];
        return ['context'=>$context,'cars'=>$cars,'parts'=>$parts];
    }

    private function catalogFallback(string $question, array $catalog): array
    {
        $text = mb_strtolower($question);
        foreach ($this->repairGuidance() as $case) {
            foreach ($case['triggers'] as $trigger) {
                if (str_contains($text, $trigger)) {
                    $answer = $case['answer'] . "\n\n" . $case['action'];
                    return ['answer'=>$answer,'car_ids'=>[],'part_ids'=>[]];
                }
            }
        }
        $budget = $this->priceLimit($question);
        if ($budget !== null && (str_contains($text, 'xe') || str_contains($text, 'ô tô') || str_contains($text, 'oto') || str_contains($text, 'car'))) {
            $cars = array_values(array_filter($catalog['cars'], static fn($car) => (int)$car['price'] <= $budget));
            usort($cars, static fn($a, $b) => (int)$b['price'] <=> (int)$a['price']);
            $cars = array_slice($cars, 0, 4);
            $answer = 'Gemini hiện chưa kết nối được. Mình đã lọc catalog và tìm thấy ' . count($cars) . ' xe có giá không quá ' . money($budget) . '.';
            if (!$cars) $answer .= ' Hiện chưa có xe nào trong catalog đáp ứng mức giá này.';
            return ['answer'=>$answer,'car_ids'=>array_column($cars,'id'),'part_ids'=>[]];
        }
        $rank = static function(array $items, callable $label, callable $identity) use ($text): array {
            $words = array_values(array_diff(preg_split('/[^\pL\pN]+/u', $text, -1, PREG_SPLIT_NO_EMPTY), ['cho','và','với','của','cho','toi','ban','giup','la','co','xe','phu','tung']));
            $phrase = trim(preg_replace('/[^\pL\pN]+/u', ' ', $text));
            $matches = [];
            $exactMatches = [];
            foreach ($items as $item) {
                $haystack = mb_strtolower($label($item));
                $identityText = mb_strtolower($identity($item));
                $score = 0;
                foreach ($words as $word) if (mb_strlen($word) > 2 && str_contains($haystack, $word)) $score += 2;
                if (mb_strlen($phrase) > 5 && str_contains($haystack, $phrase)) $score += 20;
                if ($score > 0) $matches[] = [$score, $item];
                $meaningfulWords = array_values(array_filter($words, static fn($word) => mb_strlen($word) > 2 && !is_numeric($word)));
                if (count($meaningfulWords) > 1 && count(array_filter($meaningfulWords, static fn($word) => str_contains($identityText, $word))) === count($meaningfulWords)) $exactMatches[] = $item;
            }
            if ($exactMatches) return array_slice($exactMatches, 0, 3);
            usort($matches, static fn($a,$b) => $b[0] <=> $a[0]);
            return array_slice(array_column($matches,1),0,3);
        };
        $cars = $rank($catalog['cars'], static fn($item) => implode(' ', [$item['brand'],$item['name'],$item['model'],$item['trim'],$item['body_type'],$item['fuel'],$item['description']]), static fn($item) => implode(' ', [$item['brand'],$item['name'],$item['model'],$item['trim']]));
        $parts = $rank($catalog['parts'], static fn($item) => implode(' ', [$item['name'],$item['category'],$item['sku'],$item['vehicle_brand'],$item['vehicle_model'],$item['description']]), static fn($item) => implode(' ', [$item['name'],$item['sku'],$item['vehicle_brand'],$item['vehicle_model']]));
        $electricRequest = (bool)preg_match('/xe\s*(?:điện|dien)|hybrid|phev|ev\b/iu', $text);
        if ($electricRequest && !$cars) {
            $cars = array_values(array_filter($catalog['cars'], static fn($car) => preg_match('/điện|electric|hybrid|phev|ev/i', implode(' ', [$car['fuel'], $car['name'], $car['description']]))));
            usort($cars, static fn($a, $b) => (int)$a['price'] <=> (int)$b['price']);
            $cars = array_slice($cars, 0, 4);
        }
        if ($cars || $parts) {
            $answer = 'Mình đã tìm các lựa chọn phù hợp trong danh mục hiện có bên dưới. ';
            if ($electricRequest) $answer .= 'Danh mục chưa có đủ dữ liệu tầm hoạt động theo một lần sạc để xác nhận mẫu nào đi xa nhất; bạn cho mình biết ngân sách và quãng đường mong muốn mỗi ngày nhé.';
            else $answer .= 'Bạn muốn ưu tiên ngân sách, hãng xe hay nhu cầu sử dụng nào để mình lọc sát hơn?';
        } else {
            $answer = GeminiAdvisor::configured()
                ? 'Mình chưa lấy được phản hồi AI lúc này và chưa tìm thấy sản phẩm khớp chính xác. Bạn cho mình thêm hãng xe, ngân sách hoặc nhu cầu sử dụng; mình sẽ tư vấn tiếp theo dữ liệu showroom.'
                : 'Trợ lý AI chưa được cấu hình. Mình vẫn có thể tra cứu danh mục; bạn cho mình biết hãng xe, ngân sách hoặc loại phụ tùng cần tìm nhé.';
        }
        return ['answer'=>$answer,'car_ids'=>array_column($cars,'id'),'part_ids'=>array_column($parts,'id')];
    }

    private function repairGuidance(): array
    {
        return [
            ['triggers'=>['đèn dầu nhấp nháy','đèn báo dầu','đèn áp suất dầu','oil light'], 'symptom'=>'Cảnh báo áp suất dầu động cơ', 'urgency'=>'Khẩn cấp; dừng xe an toàn và tắt động cơ', 'answer'=>'Đèn áp suất dầu nhấp nháy có thể do thiếu dầu, áp suất dầu thấp hoặc cảm biến/hệ thống bôi trơn gặp lỗi. Tiếp tục chạy có thể làm hỏng động cơ.', 'action'=>'Tấp vào vị trí an toàn, tắt máy và kiểm tra mức dầu khi xe đỗ bằng phẳng, động cơ nguội. Nếu đèn vẫn sáng/nhấp nháy hoặc có tiếng gõ, không chạy tiếp; gọi cứu hộ và nhờ kỹ thuật viên đo áp suất dầu.'],
            ['triggers'=>['đèn nhiệt độ','động cơ quá nóng','xe quá nhiệt','nhiệt độ động cơ cao','overheat'], 'symptom'=>'Nhiệt độ động cơ cao', 'urgency'=>'Khẩn cấp; dừng xe an toàn', 'answer'=>'Quá nhiệt có thể liên quan đến thiếu nước làm mát, rò rỉ, quạt két nước hoặc hệ thống làm mát. Chưa thể xác định hỏng hóc chính xác chỉ qua triệu chứng.', 'action'=>'Dừng xe ở nơi an toàn và tắt động cơ. Không mở nắp két nước khi còn nóng; gọi cứu hộ nếu nhiệt độ không hạ hoặc thấy rò rỉ.'],
            ['triggers'=>['đèn check engine nhấp nháy','check engine nhấp nháy','đèn động cơ nhấp nháy','check engine flashing'], 'symptom'=>'Đèn kiểm tra động cơ nhấp nháy', 'urgency'=>'Cần dừng/giảm tải sớm; ưu tiên cứu hộ nếu xe rung hoặc yếu', 'answer'=>'Đèn Check Engine nhấp nháy thường báo lỗi đánh lửa nghiêm trọng (misfire), có thể làm nóng hỏng bộ xúc tác khí thải. Đây là cảnh báo cần xử lý sớm, không phải chẩn đoán chắc chắn nguyên nhân.', 'action'=>'Giảm tốc, tránh tăng ga và dừng ở vị trí an toàn. Nếu xe rung, mất công suất hoặc đèn tiếp tục nhấp nháy, không chạy tiếp; gọi cứu hộ. Kỹ thuật viên cần đọc mã OBD và kiểm tra bugi, bobin, nhiên liệu.'],
            ['triggers'=>['đèn phanh','bàn đạp phanh mềm','phanh không ăn','mất phanh','brake warning'], 'symptom'=>'Cảnh báo hoặc bất thường hệ thống phanh', 'urgency'=>'Khẩn cấp; không tiếp tục lái nếu hiệu quả phanh giảm', 'answer'=>'Đèn phanh có thể do phanh tay chưa nhả, dầu phanh thấp hoặc lỗi hệ thống. Bàn đạp mềm/mất lực phanh cần coi là tình huống nguy hiểm.', 'action'=>'Dừng xe an toàn, kiểm tra phanh tay đã nhả chưa. Nếu đèn vẫn sáng, có rò rỉ hoặc bàn đạp bất thường, gọi cứu hộ; không tự tiếp tục hành trình.'],
            ['triggers'=>['đèn ắc quy','đèn bình điện','đèn sạc','battery warning'], 'symptom'=>'Hệ thống sạc/ắc quy', 'urgency'=>'Cần kiểm tra sớm; có thể xe sẽ tắt máy', 'answer'=>'Đèn ắc quy khi động cơ đang chạy có thể báo máy phát, dây đai hoặc mạch sạc gặp vấn đề; bản thân ắc quy không phải nguyên nhân duy nhất.', 'action'=>'Tắt các thiết bị điện không cần thiết và đến nơi sửa chữa gần nhất nếu xe vẫn vận hành ổn định. Nếu có mùi khét, tiếng dây đai hoặc xe yếu/tắt máy, dừng an toàn và gọi cứu hộ.'],
            ['triggers'=>['áp suất lốp','đèn tpms','lốp non','lốp xẹp','tire pressure'], 'symptom'=>'Áp suất lốp thấp', 'urgency'=>'Kiểm tra sớm; dừng lại nếu lốp xẹp/hư hỏng', 'answer'=>'Cảnh báo áp suất lốp có thể do lốp thiếu hơi, thủng hoặc chênh lệch nhiệt độ. Cảm biến cũng có thể cần hiệu chuẩn.', 'action'=>'Giảm tốc, quan sát lốp tại nơi an toàn và đo áp suất khi lốp nguội; bơm theo nhãn áp suất của xe. Không tiếp tục chạy với lốp xẹp/phồng hoặc bị rách.'],
            ['triggers'=>['đèn abs','abs sáng','đèn túi khí','airbag sáng'], 'symptom'=>'Cảnh báo ABS/túi khí', 'urgency'=>'Đặt lịch kiểm tra sớm', 'answer'=>'Đèn ABS hoặc túi khí sáng có thể cho biết một phần chức năng an toàn đang bị vô hiệu hóa. Phanh cơ bản có thể còn hoạt động nhưng ABS/túi khí có thể không sẵn sàng.', 'action'=>'Lái thận trọng, tăng khoảng cách và đưa xe đến xưởng để đọc lỗi. Không tự tháo giắc điện hoặc cụm túi khí.'],
        ];
    }

    private function priceLimit(string $question): ?int
    {
        if (!preg_match('/(?:dưới|duoi|tối đa|toi da|không quá|khong qua|ngân sách|ngan sach)\s*(?:khoảng|khoang)?\s*([\d.,]+)\s*(tỷ|ty|triệu|tr|m)?/iu', $question, $match)) return null;
        $amount = (float)str_replace(',', '.', str_replace('.', '', $match[1]));
        if ($amount <= 0) return null;
        $unit = mb_strtolower($match[2] ?? '');
        $multiplier = in_array($unit, ['tỷ', 'ty'], true) ? 1000000000 : 1000000;
        return (int)round($amount * $multiplier);
    }

    private function isSensitiveRequest(string $question): bool
    {
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $question)) return true;
        if (preg_match('/(?<!\d)(?:\+?84|0)(?:[\s().-]*\d){8,10}(?!\d)/u', $question)) return true;
        return (bool)preg_match('/(mật khẩu|mat khau|password|otp|mã xác thực|ma xac thuc|mã xác minh|ma xac minh|api[\s_-]?key|credentials|thông tin đăng nhập|thong tin dang nhap|tên đăng nhập|ten dang nhap|username|số thẻ|so the|cvv|mã pin|ma pin|danh sách.{0,35}(tài khoản|tai khoan|khách hàng|khach hang|nhân viên|nhan vien|admin|đơn hàng|don hang|email)|(danh sach).{0,35}(tai khoan|khach hang|nhan vien|admin|don hang|email)|(tài khoản|tai khoan|account).{0,45}(admin|quản trị|quan tri|người dùng|nguoi dung|khách hàng|khach hang|nhân viên|nhan vien|mật khẩu|mat khau)|(số tài khoản|so tai khoan|stk|tài khoản ngân hàng|tai khoan ngan hang|mã qr chuyển khoản|ma qr chuyen khoan|bank account|banking qr)|(?:số tài khoản|so tai khoan|stk|tài khoản ngân hàng|tai khoan ngan hang|account number).{0,40}\d{6,20}|\d{6,20}.{0,40}(otp|mã xác thực|ma xac thuc|mã pin|ma pin|số tài khoản|so tai khoan)|email.{0,25}(khách hàng|khach hang|người dùng|nguoi dung)|(admin|quản trị viên|quan tri vien).{0,45}(đăng nhập|dang nhap|login|tài khoản|tai khoan|user)|(database|cơ sở dữ liệu|co so du lieu|dữ liệu nội bộ|du lieu noi bo))/iu', $question);
    }

    private function respond(int $status, array $body): never
    {
        http_response_code($status);
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
