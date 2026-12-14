-- Enable SePay as a checkout payment provider on an existing database.
ALTER TABLE payments MODIFY provider ENUM('CPAY','SHOWROOM','BANK_TRANSFER','SEPAY') NOT NULL;
