-- Car Rental System - import this file in phpMyAdmin (SQL tab) or run: mysql -u root < database.sql
DROP DATABASE IF EXISTS car_rental;
CREATE DATABASE car_rental CHARACTER SET utf8mb4;
USE car_rental;

CREATE TABLE Office (
  office_id INT AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(80) NOT NULL,
  city      VARCHAR(60) NOT NULL,
  country   VARCHAR(60) NOT NULL,
  address   VARCHAR(150),
  phone     VARCHAR(20)
);

CREATE TABLE Car (
  car_id       INT AUTO_INCREMENT PRIMARY KEY,
  plate_id     VARCHAR(15) NOT NULL UNIQUE,
  brand        VARCHAR(40) NOT NULL,
  model        VARCHAR(40) NOT NULL,
  year         INT NOT NULL,
  color        VARCHAR(20),
  category     VARCHAR(20),
  transmission ENUM('Manual','Automatic') NOT NULL,
  fuel_type    ENUM('Petrol','Diesel','Electric','Hybrid') NOT NULL,
  seats        INT NOT NULL,
  daily_rate   DECIMAL(8,2) NOT NULL,
  status       ENUM('Active','Rented','Out of service') NOT NULL DEFAULT 'Active',
  office_id    INT NOT NULL,
  CHECK (year BETWEEN 1990 AND 2100),
  CHECK (seats > 0),
  CHECK (daily_rate > 0),
  FOREIGN KEY (office_id) REFERENCES Office(office_id)
);

CREATE TABLE Customer (
  customer_id   INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(40) NOT NULL,
  last_name     VARCHAR(40) NOT NULL,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(20),
  national_id   VARCHAR(20) UNIQUE,
  license_no    VARCHAR(30) NOT NULL UNIQUE,
  address       VARCHAR(150),
  country       VARCHAR(60),
  created_at    DATE NOT NULL
);

CREATE TABLE Reservation (
  reservation_id   INT AUTO_INCREMENT PRIMARY KEY,
  customer_id      INT NOT NULL,
  car_id           INT NOT NULL,
  pickup_office_id INT NOT NULL,
  return_office_id INT NOT NULL,
  start_date       DATE NOT NULL,
  end_date         DATE NOT NULL,
  picked_up_at     DATETIME NULL,
  returned_at      DATETIME NULL,
  status           ENUM('Reserved','Picked up','Returned','Cancelled') NOT NULL DEFAULT 'Reserved',
  total_cost       DECIMAL(10,2) NOT NULL DEFAULT 0,
  CHECK (end_date >= start_date),
  FOREIGN KEY (customer_id)      REFERENCES Customer(customer_id),
  FOREIGN KEY (car_id)           REFERENCES Car(car_id),
  FOREIGN KEY (pickup_office_id) REFERENCES Office(office_id),
  FOREIGN KEY (return_office_id) REFERENCES Office(office_id)
);

CREATE TABLE Payment (
  payment_id     INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  amount         DECIMAL(10,2) NOT NULL,
  payment_date   DATE NOT NULL,
  method         ENUM('Cash','Credit card','Debit card','Online') NOT NULL,
  status         ENUM('Paid','Pending','Refunded') NOT NULL DEFAULT 'Paid',
  CHECK (amount > 0),
  FOREIGN KEY (reservation_id) REFERENCES Reservation(reservation_id)
);

CREATE TABLE Car_Status_History (
  history_id INT AUTO_INCREMENT PRIMARY KEY,
  car_id     INT NOT NULL,
  status     ENUM('Active','Rented','Out of service') NOT NULL,
  start_date DATE NOT NULL,
  end_date   DATE NULL,
  FOREIGN KEY (car_id) REFERENCES Car(car_id)
);

CREATE INDEX idx_res_dates ON Reservation(start_date, end_date);
CREATE INDEX idx_res_car   ON Reservation(car_id);
CREATE INDEX idx_pay_date  ON Payment(payment_date);

-- ---------- Sample data (passwords of all customers: 123456) ----------
INSERT INTO Office (name, city, country, address, phone) VALUES
 ('Alexandria Main','Alexandria','Egypt','Smouha','0100000001'),
 ('Cairo Airport','Cairo','Egypt','Terminal 3','0100000002'),
 ('Dubai Marina','Dubai','UAE','Marina Walk','0500000003');

INSERT INTO Car (plate_id, brand, model, year, color, category, transmission, fuel_type, seats, daily_rate, status, office_id) VALUES
 ('ABC-1234','Toyota','Corolla',2022,'White','Economy','Automatic','Petrol',5,40.00,'Active',1),
 ('XYZ-5678','Hyundai','Tucson',2023,'Black','SUV','Automatic','Diesel',5,70.00,'Rented',2),
 ('LMN-9012','BMW','320i',2021,'Blue','Luxury','Automatic','Petrol',5,110.00,'Out of service',3),
 ('QWE-3456','Kia','Picanto',2020,'Red','Economy','Manual','Petrol',4,25.00,'Active',1),
 ('DEF-7788','Nissan','Sunny',2022,'Silver','Economy','Manual','Petrol',5,30.00,'Active',1),
 ('GHI-1122','Mercedes','C200',2023,'Black','Luxury','Automatic','Petrol',5,130.00,'Active',3),
 ('JKL-3344','Tesla','Model 3',2024,'White','Luxury','Automatic','Electric',5,150.00,'Active',3),
 ('MNO-5566','Kia','Sportage',2022,'Gray','SUV','Automatic','Hybrid',5,75.00,'Rented',2);

INSERT INTO Customer (first_name,last_name,email,password_hash,phone,national_id,license_no,address,country,created_at) VALUES
 ('Ali','Hassan','ali@mail.com','$2y$10$zlzEsv6closI2OK4onfjSuL0qhcWN/1E3rzMNSIl.RAWtGHUfxAvG','0111111111','29001010100001','LIC-001','Alexandria','Egypt','2026-10-01'),
 ('Sara','Omar','sara@mail.com','$2y$10$zlzEsv6closI2OK4onfjSuL0qhcWN/1E3rzMNSIl.RAWtGHUfxAvG','0122222222','29502020200002','LIC-002','Cairo','Egypt','2026-10-05'),
 ('John','Smith','john@mail.com','$2y$10$zlzEsv6closI2OK4onfjSuL0qhcWN/1E3rzMNSIl.RAWtGHUfxAvG','0133333333','29003030300003','LIC-003','London','UK','2026-10-10'),
 ('Mona','Adel','mona@mail.com','$2y$10$zlzEsv6closI2OK4onfjSuL0qhcWN/1E3rzMNSIl.RAWtGHUfxAvG','0144444444','29804040400004','LIC-004','Giza','Egypt','2026-11-02'),
 ('Omar','Khaled','omar@mail.com','$2y$10$zlzEsv6closI2OK4onfjSuL0qhcWN/1E3rzMNSIl.RAWtGHUfxAvG','0155555555','29705050500005','LIC-005','Dubai','UAE','2026-11-15'),
 ('Lina','Fouad','lina@mail.com','$2y$10$zlzEsv6closI2OK4onfjSuL0qhcWN/1E3rzMNSIl.RAWtGHUfxAvG','0166666666','29606060600006','LIC-006','Alexandria','Egypt','2026-12-01');

INSERT INTO Reservation (customer_id,car_id,pickup_office_id,return_office_id,start_date,end_date,picked_up_at,returned_at,status,total_cost) VALUES
 (1,1,1,1,'2026-12-01','2026-12-05','2026-12-01 10:00','2026-12-05 18:00','Returned',200.00),
 (2,2,2,1,'2026-12-15','2026-12-20','2026-12-15 11:00',NULL,'Picked up',420.00),
 (3,4,1,1,'2026-11-20','2026-11-23','2026-11-20 09:00','2026-11-23 17:00','Returned',100.00),
 (4,6,3,3,'2026-12-10','2026-12-12','2026-12-10 12:00','2026-12-12 12:00','Returned',390.00),
 (5,8,2,2,'2026-12-17','2026-12-22','2026-12-17 13:00',NULL,'Picked up',450.00),
 (1,5,1,1,'2026-12-25','2026-12-28',NULL,NULL,'Reserved',120.00),
 (6,7,3,3,'2026-12-20','2026-12-24',NULL,NULL,'Reserved',750.00),
 (2,1,1,2,'2026-12-08','2026-12-10','2026-12-08 10:00','2026-12-10 16:00','Returned',120.00),
 (3,3,3,3,'2026-12-12','2026-12-14',NULL,NULL,'Cancelled',330.00),
 (4,4,1,1,'2026-12-02','2026-12-04','2026-12-02 09:30','2026-12-04 15:00','Returned',75.00);

INSERT INTO Payment (reservation_id,amount,payment_date,method,status) VALUES
 (1,200.00,'2026-12-01','Credit card','Paid'),
 (2,200.00,'2026-12-15','Cash','Paid'),
 (3,100.00,'2026-11-20','Cash','Paid'),
 (4,390.00,'2026-12-10','Online','Paid'),
 (5,150.00,'2026-12-17','Debit card','Paid'),
 (8,120.00,'2026-12-08','Cash','Paid'),
 (10,75.00,'2026-12-02','Cash','Paid');

INSERT INTO Car_Status_History (car_id,status,start_date,end_date) VALUES
 (1,'Active','2026-01-01',NULL),
 (2,'Active','2026-01-01','2026-12-14'),(2,'Rented','2026-12-15',NULL),
 (3,'Active','2026-01-01','2026-11-30'),(3,'Out of service','2026-12-01',NULL),
 (4,'Active','2026-01-01',NULL),
 (5,'Active','2026-01-01',NULL),
 (6,'Active','2026-01-01',NULL),
 (7,'Active','2026-01-01',NULL),
 (8,'Active','2026-01-01','2026-12-16'),(8,'Rented','2026-12-17',NULL);

-- ---------- Triggers (created after the sample data on purpose) ----------
DELIMITER //
CREATE TRIGGER trg_car_insert AFTER INSERT ON Car
FOR EACH ROW
BEGIN
  INSERT INTO Car_Status_History (car_id, status, start_date) VALUES (NEW.car_id, NEW.status, CURDATE());
END//

CREATE TRIGGER trg_car_status_change AFTER UPDATE ON Car
FOR EACH ROW
BEGIN
  IF OLD.status <> NEW.status THEN
    UPDATE Car_Status_History SET end_date = CURDATE() WHERE car_id = NEW.car_id AND end_date IS NULL;
    INSERT INTO Car_Status_History (car_id, status, start_date) VALUES (NEW.car_id, NEW.status, CURDATE());
  END IF;
END//
DELIMITER ;
