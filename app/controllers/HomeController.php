<?php
final class HomeController { public function index(): void { $cars=Car::all(); $banners=db()->query('SELECT * FROM banners WHERE is_active=1 ORDER BY sort_order ASC,id ASC')->fetchAll(); render('home',['cars'=>array_slice($cars,0,6),'banners'=>$banners,'categories'=>Car::categories(),'brands'=>Car::brands(),'isHomePage'=>true]); } }
