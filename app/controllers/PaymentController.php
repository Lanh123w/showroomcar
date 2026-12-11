<?php
final class PaymentController {
 public function transfer(): void { $u=require_login();$id=(int)($_GET['order']??0);$s=db()->prepare("SELECT o.*,p.id payment_id,p.transaction_code,p.amount,p.status payment_attempt FROM orders o JOIN payments p ON p.id=(SELECT MAX(id) FROM payments WHERE order_id=o.id AND provider='BANK_TRANSFER') WHERE o.id=? AND o.user_id=? AND o.payment_method='BANK_TRANSFER'");$s->execute([$id,$u['id']]);$order=$s->fetch();if(!$order){http_response_code(404);render('errors/404');return;}$local=ROOT.'/config/payment.local.php';$config=require (is_file($local)?$local:ROOT.'/config/payment.example.php');$config['fixed_amount']=(int)$order['amount'];$note='DON '.$order['order_code'].' '.$order['buyer_name'];if(function_exists('iconv')){$ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$note);if($ascii!==false)$note=$ascii;}$note=strtoupper(preg_replace('/[^A-Za-z0-9 ]/','',$note));$note=substr(trim(preg_replace('/\s+/',' ',$note)),0,50);$qrBase='https://img.vietqr.io/image/'.rawurlencode($config['bank_code'].'-'.$config['account_number'].'-compact2.png');$qr=$qrBase.'?'.http_build_query(['amount'=>(int)$order['amount'],'addInfo'=>$note,'accountName'=>$config['account_name']]);render('payments/bank-transfer',['order'=>$order,'bank'=>$config,'transferNote'=>$note,'qrUrl'=>$qr]); }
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
 public function show(): void { $u=require_login();$id=(int)($_GET['order']??0);$s=db()->prepare('SELECT o.*,p.id payment_id,p.transaction_code,p.amount,p.status payment_attempt FROM orders o JOIN payments p ON p.id=(SELECT MAX(id) FROM payments WHERE order_id=o.id) WHERE o.id=? AND o.user_id=?');$s->execute([$id,$u['id']]);$order=$s->fetch();if(!$order){http_response_code(404);render('errors/404');return;}render('payments/cpay',['order'=>$order]); }
 public function result(): void { $u=require_login();verify_csrf();$pdo=db();$pdo->beginTransaction();try{$s=$pdo->prepare('SELECT o.*,p.id payment_id,p.status payment_status FROM orders o JOIN payments p ON p.id=? AND p.order_id=o.id WHERE o.id=? AND o.user_id=? FOR UPDATE');$s->execute([(int)($_POST['payment_id']??0),(int)($_POST['order_id']??0),$u['id']]);$o=$s->fetch();if(!$o)throw new RuntimeException('Không tìm thấy giao dịch.');if($o['payment_status']!=='PENDING'||$o['order_status']!=='PENDING_PAYMENT')throw new RuntimeException('Giao dịch đã được xử lý.');$result=$_POST['result']??'failed';$status=$result==='success'?'SUCCESS':($result==='cancel'?'CANCELLED':'FAILED');$pdo->prepare('UPDATE payments SET status=?,processed_at=NOW() WHERE id=? AND status="PENDING"')->execute([$status,$o['payment_id']]);if($status==='SUCCESS'){$pdo->prepare("UPDATE orders SET payment_status='PAID',order_status='PENDING_CONFIRMATION' WHERE id=?")->execute([$o['id']]);$pdo->prepare('INSERT INTO order_status_history(order_id,status,note) VALUES(?,?,?)')->execute([$o['id'],'PENDING_CONFIRMATION','CPay thanh toán thành công']);}$pdo->commit();flash($status==='SUCCESS'?'Thanh toán CPay thành công.':'Giao dịch '.$status.'. Bạn có thể thử lại từ danh sách đơn.',$status==='SUCCESS'?'success':'warning');redirect('orders');}catch(Throwable $e){$pdo->rollBack();flash($e->getMessage(),'danger');redirect('orders');} }
}
