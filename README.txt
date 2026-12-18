CAR RENTAL SYSTEM - PHP + MySQL (XAMPP)
=======================================

SETUP
1. Start Apache and MySQL from the XAMPP Control Panel.
2. Open http://localhost/phpmyadmin -> SQL tab -> paste the content of database.sql -> Go
   (this creates the database "car_rental", the tables, the triggers and sample data).
3. Copy this folder to C:\xampp\htdocs\car_rental\
4. Open http://localhost/car_rental/

If your MySQL root has a password, edit it at the top of db.php.

LOGINS
- Admin:    username admin   / password admin123   (change it in db.php)
- Customer: ali@mail.com / 123456   (also sara@, john@, mona@, omar@, lina@ - same password)

FILES (who can use what)
- db.php            connection + shared helpers (included by every page)
- header.php / footer.php   shared layout and navbar
- index.php         home page
- register.php, login.php, logout.php, profile.php      customers and accounts
- cars.php          [admin] register cars, update car status, add offices
- search.php        search cars by any spec (+ available dates)
- reserve.php       [customer] reserve a car (overlap check, cost calculation)
- reservations.php  reservations list; [admin] pick up / return; cancel
- payments.php      pay a reservation and payment history
- reports.php       [admin] the 4 required reports

DATABASE LOGIC
- Triggers keep Car_Status_History updated whenever a car is added or its status changes
  (used by report 2: status of all cars on a day).
- Pick up  -> reservation = Picked up, car = Rented.
- Return   -> reservation = Returned, car = Active and moved to the return office.
- Payments cannot exceed the remaining balance of the reservation.
- All queries use PDO prepared statements; passwords use password_hash().
