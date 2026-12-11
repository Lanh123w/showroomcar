INSERT INTO settings(setting_key,setting_value) VALUES('qr_fixed_amount_enabled','1')
ON DUPLICATE KEY UPDATE setting_value=setting_value;
