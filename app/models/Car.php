<?php
final class Car {
 public static function homepageCatalog(int $page=1): array {
  $pdo=db();$perPage=12;
  $total=(int)$pdo->query('SELECT COUNT(*) FROM cars WHERE is_active=1')->fetchColumn();
  $pages=max(1,(int)ceil($total/$perPage));$page=min(max(1,$page),$pages);$offset=($page-1)*$perPage;
  $rows=$pdo->query('SELECT c.id,c.name,c.model,c.trim_name,c.year,c.price,c.image_url,c.brand,c.body_type,c.fuel_type,cat.name category FROM cars c LEFT JOIN car_categories cat ON cat.id=c.category_id WHERE c.is_active=1 ORDER BY c.brand,c.name,c.price LIMIT '.$perPage.' OFFSET '.$offset)->fetchAll();
  $metadata=$pdo->query('SELECT DISTINCT body_type,brand,fuel_type FROM cars WHERE is_active=1')->fetchAll();
  $categories=[];$brands=[];$energies=[];
  foreach($metadata as $row){
   $categories[$row['body_type']] = ['name'=>$row['body_type']];
   $brands[$row['brand']] = ['name'=>$row['brand']];
   if($row['fuel_type']!=='')$energies[$row['fuel_type']] = ['name'=>$row['fuel_type']];
  }
  return ['featured'=>$rows,'total'=>$total,'currentPage'=>$page,'categories'=>array_values($categories),'brands'=>array_values($brands),'energies'=>array_values($energies)];
 }
 public static function all(string $q='', string $brand='', string $body='', array $filters=[]): array {
  $sql='SELECT c.*, cat.name category FROM cars c LEFT JOIN car_categories cat ON cat.id=c.category_id WHERE c.is_active=1'; $args=[];
  if($q!==''){ $sql.=' AND (c.name LIKE ? OR c.model LIKE ? OR c.trim_name LIKE ? OR c.brand LIKE ? OR c.description LIKE ?)'; $like="%$q%"; array_push($args,$like,$like,$like,$like,$like); }
  if($brand!==''){ $sql.=' AND c.brand=?'; $args[]=$brand; }
  if($body!==''){ $sql.=' AND c.body_type=?'; $args[]=$body; }
  $fuel=trim((string)($filters['fuel_type']??''));if($fuel!==''){$sql.=' AND c.fuel_type=?';$args[]=$fuel;}
  $min=filter_var($filters['min_price']??'',FILTER_VALIDATE_INT);$max=filter_var($filters['max_price']??'',FILTER_VALIDATE_INT);
  if($min!==false&&$min>=0){$sql.=' AND c.price>=?';$args[]=$min;}if($max!==false&&$max>=0){$sql.=' AND c.price<=?';$args[]=$max;}
  if(($filters['availability']??'')==='available')$sql.=' AND c.stock>0';
  $order=match((string)($filters['sort']??'featured')){'price_asc'=>'c.price ASC,c.name ASC','price_desc'=>'c.price DESC,c.name ASC','name'=>'c.name ASC','year_desc'=>'c.year DESC,c.name ASC',default=>'c.brand,c.name,c.price'};
  $sql=str_replace('SELECT c.*, cat.name category','SELECT c.*, cat.name category,(SELECT GROUP_CONCAT(color_name SEPARATOR ", ") FROM car_colors colors WHERE colors.car_id=c.id) color_options',$sql);$s=db()->prepare($sql.' ORDER BY '.$order);$s->execute($args);return $s->fetchAll();
 }
 public static function categories(): array { return db()->query('SELECT DISTINCT body_type name FROM cars WHERE is_active=1 ORDER BY body_type')->fetchAll(); }
 public static function brands(): array { return db()->query('SELECT DISTINCT brand name FROM cars WHERE is_active=1 ORDER BY brand')->fetchAll(); }
 public static function fuelTypes(): array { return db()->query("SELECT DISTINCT fuel_type name FROM cars WHERE is_active=1 AND fuel_type<>'' ORDER BY fuel_type")->fetchAll(); }
 public static function byCategory(int $id): array { $s=db()->prepare('SELECT c.*,cc.name category FROM cars c JOIN car_categories cc ON cc.id=c.category_id WHERE c.category_id=? AND c.is_active=1 ORDER BY c.created_at DESC');$s->execute([$id]);return $s->fetchAll(); }
 public static function find(int $id): ?array { $s=db()->prepare('SELECT c.*,cat.name category FROM cars c LEFT JOIN car_categories cat ON cat.id=c.category_id WHERE c.id=? AND c.is_active=1');$s->execute([$id]);$car=$s->fetch();if(!$car)return null;$s=db()->prepare('SELECT id,color_name,hex_code,price_delta,image_url FROM car_colors WHERE car_id=? ORDER BY id');$s->execute([$id]);$car['colors']=$s->fetchAll();$s=db()->prepare('SELECT id,color_id,image_type,image_url,alt_text FROM car_images WHERE car_id=? ORDER BY sort_order,id');$s->execute([$id]);$car['images']=$s->fetchAll();return $car; }
 public static function byIds(array $ids): array { $ids=array_values(array_unique(array_filter(array_map('intval',$ids),fn($id)=>$id>0)));if(!$ids)return [];$marks=implode(',',array_fill(0,count($ids),'?'));$s=db()->prepare("SELECT c.*,cat.name category FROM cars c LEFT JOIN car_categories cat ON cat.id=c.category_id WHERE c.is_active=1 AND c.id IN ($marks)");$s->execute($ids);$rows=$s->fetchAll();$by=[];foreach($rows as $row)$by[$row['id']]=$row;return array_values(array_filter(array_map(fn($id)=>$by[$id]??null,$ids))); }
}
