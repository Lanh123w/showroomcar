INSERT INTO banners(title,image_url,link_url,sort_order,is_active)
SELECT 'SUV cho hành trình gia đình','/assets/images/banners/journey-suv.jpg','/cars?body_type=SUV',3,1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title='SUV cho hành trình gia đình');
INSERT INTO banners(title,image_url,link_url,sort_order,is_active)
SELECT 'Khám phá xe điện và hybrid','/assets/images/banners/electric-future.jpg','/cars?fuel_type=Điện',4,1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title='Khám phá xe điện và hybrid');
INSERT INTO banners(title,image_url,link_url,sort_order,is_active)
SELECT 'Trải nghiệm tại showroom','/assets/images/banners/showroom-experience.jpg','/test-drive',5,1
WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title='Trải nghiệm tại showroom');

-- Replace the original illustrated sample slides with the real photographs stored locally.
UPDATE banners SET image_url='/assets/images/banners/journey-suv.jpg'
WHERE image_url='/assets/images/banners/journey-suv.svg';
UPDATE banners SET image_url='/assets/images/banners/electric-future.jpg'
WHERE image_url='/assets/images/banners/electric-future.svg';
UPDATE banners SET image_url='/assets/images/banners/showroom-experience.jpg'
WHERE image_url='/assets/images/banners/showroom-experience.svg';
UPDATE banners SET image_url='/assets/images/banners/showroom-lineup.jpg'
WHERE image_url='/assets/images/ford-uploads/banner1.jfif';
UPDATE banners SET image_url='/assets/images/banners/ford-pickup.jpg'
WHERE image_url='/assets/images/ford-uploads/banner2.jfif';
