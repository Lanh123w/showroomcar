<?php
final class HomeController { public function index(): void { $cars=Car::featured(6); $banners=db()->query('SELECT * FROM banners WHERE is_active=1 ORDER BY sort_order ASC,id ASC')->fetchAll(); render('home',['cars'=>$cars,'banners'=>$banners,'categories'=>Car::categories(),'brands'=>Car::brands(),'isHomePage'=>true]); } }
