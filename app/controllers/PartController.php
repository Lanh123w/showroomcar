<?php
final class PartController
{
    private function filters(): array
    {
        return ['q'=>trim((string)($_GET['q']??'')),'brand'=>trim((string)($_GET['brand']??'')),'model'=>trim((string)($_GET['model']??'')),'category'=>trim((string)($_GET['category']??'')),'min_price'=>trim((string)($_GET['min_price']??'')),'max_price'=>trim((string)($_GET['max_price']??'')),'availability'=>trim((string)($_GET['availability']??'')),'sort'=>trim((string)($_GET['sort']??'featured'))];
    }

    public function index(): void
    {
        $filters=$this->filters();$all=Part::all($filters);$total=count($all);$page=max(1,(int)($_GET['page']??1));$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);
        render('parts/index',['parts'=>array_slice($all,($page-1)*12,12),'filters'=>$filters,'totalParts'=>$total,'currentPage'=>$page,'totalPages'=>$pages,'paginationPath'=>'parts','paginationParams'=>array_filter($_GET,static fn($key)=>$key!=='page',ARRAY_FILTER_USE_KEY),'categories'=>Part::categories(),'vehicleBrands'=>Part::vehicleBrands(),'vehicleModels'=>Part::vehicleModels()]);
    }

    public function search(): void
    {
        $filters=$this->filters();$rows=Part::all($filters);$fuzzy=false;
        if(!$rows && $filters['q']!==''){
            $normalize=static function(string $value):string{$value=function_exists('iconv')?(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value)?:$value):$value;return strtolower(trim(preg_replace('/[^a-z0-9]+/i',' ',$value)));};
            $queryWords=array_values(array_filter(explode(' ',$normalize($filters['q'])),static fn($word)=>strlen($word)>=3));
            if($queryWords){$candidates=Part::all(array_merge($filters,['q'=>'']));$ranked=[];
                foreach($candidates as $row){$targetWords=explode(' ',$normalize(implode(' ',[$row['name'],$row['sku'],$row['vehicle_brand'],$row['vehicle_model'],$row['category']])));$scores=[];
                    foreach($queryWords as $needle){$best=0.0;foreach($targetWords as $word){if($word==='')continue;if(str_contains($word,$needle)||str_contains($needle,$word)){$best=max($best,.9);continue;}$best=max($best,1-levenshtein($needle,$word)/max(strlen($needle),strlen($word)));}$scores[]=$best;}
                    $score=array_sum($scores)/count($scores);if($score>=.57)$ranked[]=['score'=>$score,'item'=>$row];
                }
                usort($ranked,static fn($a,$b)=>$b['score']<=>$a['score']);$rows=array_column(array_slice($ranked,0,6),'item');$fuzzy=(bool)$rows;
            }
        }
        $total=count($rows);ob_start();
        if($fuzzy){?><p class="live-search-hint" role="status">Chưa tìm thấy tên khớp “<?= e($filters['q']) ?>”. Có thể bạn đang tìm:</p><?php }
        if($rows){?><div class="parts-grid"><?php foreach(array_slice($rows,0,12) as $part){require ROOT.'/app/views/parts/card.php';}?></div><?php }else{?><div class="parts-empty"><h2>Chưa tìm thấy phụ tùng phù hợp</h2><p>Thử đổi từ khóa hoặc chọn điều kiện khác.</p></div><?php }
        $html=ob_get_clean();header('Content-Type: application/json; charset=utf-8');$params=array_filter($_GET,static fn($key)=>$key!=='page',ARRAY_FILTER_USE_KEY);echo json_encode(['count'=>$total,'label'=>$fuzzy?'Gợi ý gần đúng':$total.' sản phẩm phù hợp','html'=>$html,'pagination'=>$fuzzy?'':pagination_html('parts',$total,1,$params)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    }

    public function show(): void
    {
        $part=Part::find((int)($_GET['id']??0));if(!$part){http_response_code(404);render('errors/404');return;}render('parts/show',['part'=>$part]);
    }
}
