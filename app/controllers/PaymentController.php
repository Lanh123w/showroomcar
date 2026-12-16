<?php
use SePay\Builders\CheckoutBuilder;
use SePay\SePayClient;

final class PaymentController {
  public function receiveQr(): void {
   $config=payment_config();
   $amountOptions=[50000,100000,200000];
   $defaultAmount=50000;
   try {
    $saved=db()->query("SELECT setting_value FROM settings WHERE setting_key='receive_qr_default_amount'")->fetchColumn();
    if($saved!==false&&in_array((int)$saved,$amountOptions,true))$defaultAmount=(int)$saved;
   }catch(PDOException $e){}
   $amount=(int)($_GET['amount']??$defaultAmount);
   if(!in_array($amount,$amountOptions,true))$amount=$defaultAmount;
   $configured=true;
   foreach(['bank_code','account_number','account_name'] as $required){
    if(trim((string)($config[$required]??''))==='')$configured=false;
   }
   $qrUrl='';
   if($configured){
    $qrBase='https://img.vietqr.io/image/'.rawurlencode(($config['bank_code']??'').'-'.($config['account_number']??'').'-compact2.png');
    $qrUrl=$qrBase.'?'.http_build_query(['amount'=>$amount,'addInfo'=>'SHOWROOM','accountName'=>$config['account_name']]);
   }
   render('payments/receive-qr',['bank'=>$config,'amount'=>$amount,'amountOptions'=>$amountOptions,'qrUrl'=>$qrUrl,'configured'=>$configured]);
  }
  public function transfer(): void {
   $user=require_login();
   $id=(int)($_GET['order']??0);
   $s=db()->prepare("SELECT * FROM orders WHERE id=? AND user_id=? AND payment_method='BANK_TRANSFER' LIMIT 1");
   $s->execute([$id,$user['id']]);
   $order=$s->fetch();
   if(!$order){http_response_code(404);render('errors/404');return;}

   $s=db()->prepare("SELECT id payment_id,transaction_code,amount,status payment_attempt FROM payments WHERE order_id=? AND provider='BANK_TRANSFER' ORDER BY id DESC LIMIT 1");
   $s->execute([$id]);
   $payment=$s->fetch();
   if(!$payment){http_response_code(404);render('errors/404');return;}
   $order=array_merge($order,$payment);

   $config=payment_config();
   $canGenerateQr=true;
   foreach(['bank_code','account_number','account_name'] as $required){
    if(trim((string)($config[$required]??''))==='')$canGenerateQr=false;
   }
   $hasUploadedQr=false;
   try{$hasUploadedQr=(bool)db()->query('SELECT 1 FROM payment_qr_images WHERE id=1')->fetchColumn();}catch(PDOException $e){}
   if(!$canGenerateQr&&!$hasUploadedQr){
     http_response_code(503);
     render('payments/configuration-error',['orderCode'=>$order['order_code']]);
     return;
   }
   $config['fixed_amount']=(int)$payment['amount'];
   $note='DON '.$order['order_code'].' '.$order['buyer_name'];
   if(function_exists('iconv')){$ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$note);if($ascii!==false)$note=$ascii;}
   $note=strtoupper((string)preg_replace('/[^A-Za-z0-9 ]/','',$note));
   $note=substr(trim((string)preg_replace('/\s+/',' ',$note)),0,50);
   $qrBase='https://img.vietqr.io/image/'.rawurlencode(($config['bank_code']??'').'-'.($config['account_number']??'').'-compact2.png');
   $useUploadedQr=!$canGenerateQr&&$hasUploadedQr;
   $paymentAlreadyReceived=$payment['payment_attempt']==='SUCCESS';
   $qr=$paymentAlreadyReceived?'':($useUploadedQr?url('payment/qr-image'):$qrBase.'?'.http_build_query(['amount'=>(int)$payment['amount'],'addInfo'=>$note,'accountName'=>$config['account_name']]));
   render('payments/bank-transfer',['order'=>$order,'bank'=>$config,'transferNote'=>$note,'qrUrl'=>$qr,'hasUploadedQr'=>$useUploadedQr]);
  }
 public function qrImage(): void {
  try{$row=db()->query('SELECT mime_type,image_data FROM payment_qr_images WHERE id=1')->fetch();}catch(PDOException $e){$row=false;}
  if(!$row){http_response_code(404);exit;}
  header('Content-Type: '.$row['mime_type']);header('X-Content-Type-Options: nosniff');header('Cache-Control: public, max-age=300');header('Content-Length: '.strlen($row['image_data']));echo $row['image_data'];
 }
 public function confirmBankTransfer(): void {
  $u=require_login();
  verify_csrf();
  $id=(int)($_POST['order_id']??0);
  $pdo=db();
  $pdo->beginTransaction();
  try {
   $s=$pdo->prepare("SELECT id,order_status,payment_status FROM orders WHERE id=? AND user_id=? AND payment_method='BANK_TRANSFER' FOR UPDATE");
   $s->execute([$id,$u['id']]);
   $order=$s->fetch();
   if(!$order)throw new RuntimeException('Không tìm thấy đơn hàng.');
   $s=$pdo->prepare("SELECT id,status FROM payments WHERE order_id=? AND provider='BANK_TRANSFER' ORDER BY id DESC LIMIT 1 FOR UPDATE");
   $s->execute([$id]);
   $payment=$s->fetch();
   if(!$payment)throw new RuntimeException('Không tìm thấy giao dịch chuyển khoản.');
   if($order['order_status']==='PENDING_CONFIRMATION'&&$order['payment_status']==='PENDING'&&$payment['status']==='PENDING'){
    $pdo->commit();
    flash('Yêu cầu xác nhận chuyển khoản đã được gửi đến showroom. Đơn hàng đang chờ kiểm tra.','success');
    redirect('bank-transfer?order='.$id);
   }
   if($order['order_status']!=='PENDING_PAYMENT'||$order['payment_status']!=='UNPAID'||$payment['status']!=='PENDING')throw new RuntimeException('Đơn hàng không còn ở trạng thái chờ xác nhận chuyển khoản.');
   $pdo->prepare("UPDATE orders SET order_status='PENDING_CONFIRMATION',payment_status='PENDING' WHERE id=?")->execute([$id]);
   $pdo->prepare('INSERT INTO order_status_history(order_id,status,note) VALUES(?,?,?)')->execute([$id,'PENDING_CONFIRMATION','Khách hàng báo đã chuyển khoản, chờ showroom kiểm tra']);
   $pdo->commit();
   flash('Đã gửi yêu cầu xác nhận chuyển khoản đến showroom. Đơn hàng đang chờ kiểm tra.','success');
  } catch(Throwable $e) {
   if($pdo->inTransaction())$pdo->rollBack();
   flash($e->getMessage(),'danger');
  }
  redirect('bank-transfer?order='.$id);
 }
 public function sepayCheckout(): void {
  $user=require_login();
  $id=(int)($_GET['order']??0);
  $s=db()->prepare("SELECT id,order_code,total_amount,order_status,payment_status,payment_method FROM orders WHERE id=? AND user_id=? LIMIT 1");
  $s->execute([$id,$user['id']]);
  $order=$s->fetch();
  if(!$order||$order['payment_method']!=='SEPAY'||$order['payment_status']==='PAID') {flash('Không tìm thấy đơn SePay đang chờ thanh toán.','warning');redirect('orders');}
  $config=sepay_config();
  $merchant=trim((string)($config['merchant_id']??''));
  $secret=trim((string)($config['merchant_secret_key']??''));
  $environment=(string)($config['environment']??'sandbox');
  if($merchant===''||$secret===''||!in_array($environment,['sandbox','production'],true)) {flash('Chưa cấu hình thông tin SePay. Hãy điền config/sepay.local.php.','danger');redirect('orders');}
  try{
   $client=new SePayClient($merchant,$secret,$environment);
   $base=rtrim((string)(getenv('APP_URL')?:($config['app_url']??'http://localhost'.APP_BASE)),'/');
   $returnUrl=$base.'/sepay/return?order='.(int)$order['id'];
   $checkout=CheckoutBuilder::make()->currency('VND')->orderAmount((int)$order['total_amount'])->operation('PURCHASE')
    ->orderInvoiceNumber((string)$order['order_code'])->orderDescription('Don phu kien '.$order['order_code'])
    ->customerId((string)$user['id'])->successUrl($returnUrl.'&result=success')
    ->errorUrl($returnUrl.'&result=error')->cancelUrl($returnUrl.'&result=cancel')->build();
   $fields=$client->checkout()->generateFormFields($checkout);
   render('payments/sepay-checkout',['fields'=>$fields,'checkoutUrl'=>$client->checkout()->getCheckoutUrl($environment)]);
  }catch(Throwable $error){error_log('SePay checkout initialization failed: '.$error->getMessage());flash('Không khởi tạo được thanh toán SePay. Kiểm tra cấu hình và thử lại.','danger');redirect('orders');}
 }
 public function sepayReturn(): void {
  $user=require_login();
  $id=(int)($_GET['order']??0);
  $s=db()->prepare('SELECT payment_status FROM orders WHERE id=? AND user_id=? LIMIT 1');
  $s->execute([$id,$user['id']]);
  $status=$s->fetchColumn();
  if($status===false){flash('Không tìm thấy đơn hàng.','warning');redirect('orders');}
  flash($status==='PAID'?'SePay đã xác nhận thanh toán thành công.':'Đang chờ SePay xác nhận thanh toán. Nếu bạn đã thanh toán, trạng thái sẽ tự cập nhật sau khi nhận IPN.',$status==='PAID'?'success':'warning');
  redirect('orders');
 }
 public function sepayBankWebhook(): void {
  header('Content-Type: application/json; charset=utf-8');
  $config=sepay_config();
  $expectedKey=trim((string)($config['bank_webhook_key']??''));
  $authorization=(string)($_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'');
  $providedKey='';
  if(preg_match('/^Apikey\s+(.+)$/i',trim($authorization),$matches))$providedKey=trim($matches[1]);
  if($expectedKey===''||$providedKey===''||!hash_equals($expectedKey,$providedKey))$this->ipnResponse(401,['success'=>false,'error'=>'unauthorized']);

  $raw=(string)file_get_contents('php://input');
  $data=json_decode($raw,true);
  if(!is_array($data))$data=$_POST;
  if(!is_array($data)||$data===[])$this->ipnResponse(400,['success'=>false,'error'=>'invalid_payload']);
  $transactionId=trim((string)($data['id']??''));
  $direction=strtolower(trim((string)($data['transferType']??'')));
  if($direction!=='in')$this->ipnResponse(200,['success'=>true]);
  $amountValue=$data['transferAmount']??null;
  if(!ctype_digit($transactionId)||$transactionId==='0'||!is_numeric($amountValue)||!is_finite((float)$amountValue)||floor((float)$amountValue)!==(float)$amountValue||(float)$amountValue<1||(float)$amountValue>PHP_INT_MAX){
   $this->ipnResponse(400,['success'=>false,'error'=>'invalid_transaction']);
  }
  $transactionAmount=(int)$amountValue;
  $accountNumber=trim((string)($data['accountNumber']??''));
  $referenceCode=trim((string)($data['referenceCode']??''));
  $content=trim((string)($data['content']??$data['description']??''));
  $code=trim((string)($data['code']??''));
  $matchText=strtoupper($content.' '.$code);
  $paymentConfig=payment_config();
  $expectedAccount=preg_replace('/\D+/','',(string)($paymentConfig['account_number']??''));
  $receivedAccount=preg_replace('/\D+/','',$accountNumber);
  $outcome='REJECTED';
  $matchedOrder=null;
  if($expectedAccount!==''&&$receivedAccount!==''&&hash_equals($expectedAccount,$receivedAccount)){
   preg_match_all('/(?<![A-Z0-9])SP[0-9]{6}[A-F0-9]{6}(?![A-Z0-9])/i',$matchText,$codes);
   foreach(array_unique($codes[0]??[]) as $invoice){
    $s=db()->prepare('SELECT id,order_code,total_amount,order_status,payment_status,payment_method FROM orders WHERE order_code=? LIMIT 1');
    $s->execute([strtoupper($invoice)]);
    $matchedOrder=$s->fetch();
    if($matchedOrder)break;
   }
   $outcome=$matchedOrder?'MATCHED':'UNMATCHED';
  }

  $pdo=db();
  $pdo->beginTransaction();
  $paidOrderId=null;
  $matchedOrderIdForLog=null;
  try{
   $s=$pdo->prepare('SELECT transaction_id FROM sepay_bank_transactions WHERE transaction_id=? FOR UPDATE');
   $s->execute([$transactionId]);
   if($s->fetchColumn()!==false){$pdo->commit();$this->ipnResponse(200,['success'=>true]);}

   if($matchedOrder&&$outcome==='MATCHED'){
    $s=$pdo->prepare('SELECT id,total_amount,order_status,payment_status,payment_method FROM orders WHERE id=? FOR UPDATE');
    $s->execute([(int)$matchedOrder['id']]);
    $order=$s->fetch();
    if(!$order||$order['payment_method']!=='BANK_TRANSFER'||!in_array($order['order_status'],['PENDING_PAYMENT','PENDING_CONFIRMATION'],true)||!in_array($order['payment_status'],['UNPAID','PENDING'],true)){
     $outcome='REJECTED';
    }else{
     $s=$pdo->prepare("SELECT id,amount FROM payments WHERE order_id=? AND provider='BANK_TRANSFER' AND status='PENDING' ORDER BY id DESC LIMIT 1 FOR UPDATE");
     $s->execute([(int)$order['id']]);
     $pendingPayment=$s->fetch();
     if(!$pendingPayment||(int)$pendingPayment['amount']!==$transactionAmount||$transactionAmount>(int)$order['total_amount']){$outcome='REJECTED';}
     else{
      $isFullyPaid=$transactionAmount===(int)$order['total_amount'];
      $nextPaymentStatus=$isFullyPaid?'PAID':'PARTIAL';
      $nextOrderStatus=$isFullyPaid?'CONFIRMED':'PENDING_CONFIRMATION';
      $pdo->prepare("UPDATE payments SET status='SUCCESS',processed_at=NOW() WHERE id=? AND status='PENDING'")->execute([(int)$pendingPayment['id']]);
      $pdo->prepare('UPDATE orders SET payment_status=?,order_status=? WHERE id=?')->execute([$nextPaymentStatus,$nextOrderStatus,(int)$order['id']]);
      $historyNote=$isFullyPaid?'SePay xác nhận đã nhận đủ tiền; đơn tự động được xác nhận':'Đã nhận khoản chuyển tiền theo QR cố định; đơn còn chờ showroom xác nhận phần thanh toán còn lại';
      $pdo->prepare('INSERT INTO order_status_history(order_id,status,note) VALUES(?,?,?)')->execute([(int)$order['id'],$nextOrderStatus,$historyNote]);
      $matchedOrderIdForLog=(int)$order['id'];
      if($isFullyPaid)$paidOrderId=(int)$order['id'];
     }
    }
   }
   $pdo->prepare('INSERT INTO sepay_bank_transactions(transaction_id,order_id,account_number,transfer_amount,reference_code,transaction_content,outcome) VALUES(?,?,?,?,?,?,?)')
    ->execute([$transactionId,$outcome==='MATCHED'?$matchedOrderIdForLog:null,substr($accountNumber,0,80),$transactionAmount,substr($referenceCode,0,100),mb_substr($content,0,500,'UTF-8'),$outcome]);
   $pdo->commit();
  }catch(Throwable $error){
   if($pdo->inTransaction())$pdo->rollBack();
   error_log('SePay bank webhook processing failed: '.$error->getMessage());
   $this->ipnResponse(500,['success'=>false,'error'=>'processing_failed']);
  }
  if($paidOrderId!==null){try{OrderReceiptMailer::sendPaidOrder($paidOrderId);}catch(Throwable $mailError){error_log('SePay bank transfer receipt email failed: '.$mailError->getMessage());}}
  $this->ipnResponse(200,['success'=>true]);
 }
 public function sepayIpn(): void {
  header('Content-Type: application/json; charset=utf-8');
  $config=sepay_config();
  $secret=trim((string)($config['ipn_secret_key']??''));
  $provided=(string)($_SERVER['HTTP_X_SECRET_KEY']??'');
  if($secret===''||!hash_equals($secret,$provided)){$this->ipnResponse(401,['success'=>false,'error'=>'unauthorized']);}
  $data=json_decode((string)file_get_contents('php://input'),true);
  if(!is_array($data)||!is_array($data['order']??null)||!is_array($data['transaction']??null)){$this->ipnResponse(400,['success'=>false,'error'=>'invalid_payload']);}
  if(($data['notification_type']??'')!=='ORDER_PAID'){$this->ipnResponse(200,['success'=>true,'ignored'=>true]);}
  $invoice=trim((string)($data['order']['order_invoice_number']??''));
  $currency=strtoupper((string)($data['order']['order_currency']??''));
  $orderStatus=strtoupper((string)($data['order']['order_status']??''));
  $transactionStatus=strtoupper((string)($data['transaction']['transaction_status']??''));
  $orderAmount=(int)round((float)($data['order']['order_amount']??0));
  $transactionAmount=(int)round((float)($data['transaction']['transaction_amount']??0));
  if($invoice===''||$currency!=='VND'||$orderStatus!=='CAPTURED'||$transactionStatus!=='APPROVED'||$orderAmount<1||$transactionAmount!==$orderAmount){$this->ipnResponse(400,['success'=>false,'error'=>'payment_not_valid']);}

  $pdo=db();
  $pdo->beginTransaction();
  $paidOrderId=null;
  try{
   $s=$pdo->prepare("SELECT id,total_amount,order_status,payment_status,payment_method FROM orders WHERE order_code=? FOR UPDATE");
   $s->execute([$invoice]);
   $order=$s->fetch();
   if(!$order){$pdo->rollBack();$this->ipnResponse(404,['success'=>false,'error'=>'order_not_found']);}
   if($order['payment_status']==='PAID'){$pdo->commit();$this->ipnResponse(200,['success'=>true,'duplicate'=>true]);}
   if($order['payment_method']!=='SEPAY'||(int)$order['total_amount']!==$orderAmount||$order['order_status']!=='PENDING_PAYMENT'||$order['payment_status']!=='UNPAID'){
    $pdo->rollBack();$this->ipnResponse(400,['success'=>false,'error'=>'order_amount_or_status_mismatch']);
   }
   $s=$pdo->prepare("SELECT id FROM payments WHERE order_id=? AND provider='SEPAY' AND status='PENDING' ORDER BY id DESC LIMIT 1 FOR UPDATE");
   $s->execute([(int)$order['id']]);
   $paymentId=$s->fetchColumn();
   if(!$paymentId){$pdo->rollBack();$this->ipnResponse(404,['success'=>false,'error'=>'payment_not_found']);}
   $pdo->prepare("UPDATE payments SET status='SUCCESS',processed_at=NOW() WHERE id=? AND status='PENDING'")->execute([(int)$paymentId]);
   $pdo->prepare("UPDATE orders SET payment_status='PAID',order_status='CONFIRMED' WHERE id=?")->execute([(int)$order['id']]);
   $pdo->prepare('INSERT INTO order_status_history(order_id,status,note) VALUES(?,?,?)')->execute([(int)$order['id'],'CONFIRMED','SePay IPN xác nhận đã nhận đủ tiền; đơn tự động được xác nhận']);
   $paidOrderId=(int)$order['id'];
   $pdo->commit();
  }catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();error_log('SePay IPN processing failed: '.$error->getMessage());$this->ipnResponse(500,['success'=>false,'error'=>'processing_failed']);}
  try{OrderReceiptMailer::sendPaidOrder($paidOrderId);}catch(Throwable $mailError){error_log('SePay paid-order receipt email failed: '.$mailError->getMessage());}
  $this->ipnResponse(200,['success'=>true]);
 }
 private function ipnResponse(int $status,array $body): never {http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
 public function show(): void { $u=require_login();$id=(int)($_GET['order']??0);$s=db()->prepare('SELECT o.*,p.id payment_id,p.transaction_code,p.amount,p.status payment_attempt FROM orders o JOIN payments p ON p.id=(SELECT MAX(id) FROM payments WHERE order_id=o.id) WHERE o.id=? AND o.user_id=?');$s->execute([$id,$u['id']]);$order=$s->fetch();if(!$order){http_response_code(404);render('errors/404');return;}render('payments/cpay',['order'=>$order]); }
 public function result(): void {
  $u=require_login();
  verify_csrf();
  $pdo=db();
  $pdo->beginTransaction();
  $paidOrderId=null;
  try {
   $s=$pdo->prepare('SELECT o.*,p.id payment_id,p.status payment_status FROM orders o JOIN payments p ON p.id=? AND p.order_id=o.id WHERE o.id=? AND o.user_id=? FOR UPDATE');
   $s->execute([(int)($_POST['payment_id']??0),(int)($_POST['order_id']??0),$u['id']]);
   $o=$s->fetch();
   if(!$o)throw new RuntimeException('Không tìm thấy giao dịch.');
   if($o['payment_status']!=='PENDING'||$o['order_status']!=='PENDING_PAYMENT')throw new RuntimeException('Giao dịch đã được xử lý.');
   $result=$_POST['result']??'failed';
   $status=$result==='success'?'SUCCESS':($result==='cancel'?'CANCELLED':'FAILED');
   $pdo->prepare('UPDATE payments SET status=?,processed_at=NOW() WHERE id=? AND status="PENDING"')->execute([$status,$o['payment_id']]);
   if($status==='SUCCESS'){
    $pdo->prepare("UPDATE orders SET payment_status='PAID',order_status='PENDING_CONFIRMATION' WHERE id=?")->execute([$o['id']]);
    $pdo->prepare('INSERT INTO order_status_history(order_id,status,note) VALUES(?,?,?)')->execute([$o['id'],'PENDING_CONFIRMATION','CPay thanh toán thành công']);
    $paidOrderId=(int)$o['id'];
   }
   $pdo->commit();
   $emailFailed=false;
   if($paidOrderId!==null){try{OrderReceiptMailer::sendPaidOrder($paidOrderId);}catch(Throwable $mailError){$emailFailed=true;error_log('Paid-order receipt email failed: '.$mailError->getMessage());}}
   $message=$status==='SUCCESS'?'Thanh toán CPay thành công.'.($emailFailed?' Chưa gửi được email biên nhận; vui lòng liên hệ showroom.':' Biên nhận đã được gửi qua email.'):'Giao dịch '.$status.'. Bạn có thể thử lại từ danh sách đơn.';
   flash($message,$status==='SUCCESS'?'success':'warning');
   redirect('orders');
  } catch(Throwable $e) {
   if($pdo->inTransaction())$pdo->rollBack();
   flash($e->getMessage(),'danger');
   redirect('orders');
  }
 }

}
