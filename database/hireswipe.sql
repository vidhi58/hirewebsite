-- HireSwipe Phase 1 - structure + reference data + sample data
-- Sample users all use the password:  password
CREATE DATABASE IF NOT EXISTS hireswipe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hireswipe;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS subscriptions, notifications, invitations, interests, employer_interests, rejections, jobs,
  seeker_preferences, seeker_industries, seeker_tickets, seeker_profiles, employer_profiles, company_preferences, industries, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(20) NULL,
  phone_verified TINYINT(1) NOT NULL DEFAULT 0,
  password_hash VARCHAR(255) NOT NULL,
  first_name VARCHAR(100) NULL,
  last_name VARCHAR(100) NULL,
  signin_method ENUM('password','google') NOT NULL DEFAULT 'password',
  settings TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE industries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, description VARCHAR(255) NULL) ENGINE=InnoDB;
CREATE TABLE company_preferences (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL) ENGINE=InnoDB;

CREATE TABLE employer_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  company_name VARCHAR(255) NOT NULL,
  contact_phone VARCHAR(20) NULL,
  company_email VARCHAR(190) NULL,
  address VARCHAR(255) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  industry_id INT UNSIGNED NOT NULL,
  position VARCHAR(255) NOT NULL,
  employment_type VARCHAR(30) NOT NULL,
  salary INT UNSIGNED NOT NULL DEFAULT 0,
  job_detail TEXT NOT NULL,
  logo VARCHAR(60) NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB;

CREATE TABLE seeker_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  age TINYINT UNSIGNED NOT NULL,
  address VARCHAR(255) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  nationality VARCHAR(255) NOT NULL,
  qualification VARCHAR(255) NOT NULL,
  experience TINYINT UNSIGNED NOT NULL,
  expected_salary INT UNSIGNED NOT NULL,
  employment_type VARCHAR(30) NOT NULL,
  work_type VARCHAR(20) NULL,
  about TEXT NULL,
  picture VARCHAR(60) NULL,
  cv_file VARCHAR(60) NULL,
  cv_name VARCHAR(255) NULL,
  cv_size INT UNSIGNED NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE seeker_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  pdf_file VARCHAR(60) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE seeker_industries (seeker_id INT UNSIGNED NOT NULL, industry_id INT UNSIGNED NOT NULL, PRIMARY KEY(seeker_id,industry_id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE, FOREIGN KEY (industry_id) REFERENCES industries(id)) ENGINE=InnoDB;
CREATE TABLE seeker_preferences (seeker_id INT UNSIGNED NOT NULL, pref_id INT UNSIGNED NOT NULL, PRIMARY KEY(seeker_id,pref_id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE, FOREIGN KEY (pref_id) REFERENCES company_preferences(id)) ENGINE=InnoDB;

CREATE TABLE jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  position VARCHAR(255) NULL,
  employment_type VARCHAR(30) NOT NULL,
  job_type VARCHAR(30) NOT NULL,
  workplace_type VARCHAR(20) NOT NULL,
  experience_required TINYINT UNSIGNED NOT NULL,
  salary INT UNSIGNED NOT NULL,
  address VARCHAR(255) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- kind 'job': seeker rejected job (employer_id=0). kind 'candidate': employer rejected seeker (job_id=0).
CREATE TABLE rejections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('job','candidate') NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL DEFAULT 0,
  employer_id INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rej (kind,seeker_id,job_id,employer_id)
) ENGINE=InnoDB;

-- employer showed interest in a candidate from the candidate cards
CREATE TABLE employer_interests (
  employer_id INT UNSIGNED NOT NULL, seeker_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(employer_id,seeker_id)
) ENGINE=InnoDB;

CREATE TABLE interests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT UNSIGNED NOT NULL,
  employer_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  applied TINYINT(1) NOT NULL DEFAULT 0,
  seeker_interested TINYINT(1) NOT NULL DEFAULT 0,
  employer_interested TINYINT(1) NOT NULL DEFAULT 0,
  video_link VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_int (seeker_id,job_id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE invitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_inv (employer_id,seeker_id,job_id),
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id) ON DELETE CASCADE,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  role ENUM('seeker','employer') NOT NULL,
  title VARCHAR(190) NOT NULL,
  message VARCHAR(500) NOT NULL,
  type VARCHAR(30) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_n (user_id,role,is_read),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan ENUM('trial','monthly','quarterly','yearly') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- reference data ----------
INSERT INTO industries(name,description) VALUES
('Consulting & Strategy','Business consulting and strategy'),('Design & Architecture','Design, architecture and creative work'),
('Education & Training','Teaching and training'),('Engineering','Engineering roles'),
('Farming, Animal & Conservation','Agriculture, animals and conservation'),('Government & Defence','Public sector and defence'),
('Healthcare & Medical','Health and medical services'),('Hospitality & Tourism','Hotels, food and travel'),
('Human Resources & Recruitment','HR and recruiting'),('Information & Communication Technology','IT and telecom'),
('Insurance & Superannuation','Insurance and pension'),('Legal','Law and legal services'),
('Manufacturing, Transport & Logistics','Factories, transport and supply chain'),('Marketing & Communications','Marketing, PR and media'),
('Mining, Resources & Energy','Mining and energy'),('Real Estate & Property','Property and real estate'),
('Retail & Consumer Products','Retail and consumer goods'),('Sales','Sales roles');
INSERT INTO company_preferences(name) VALUES ('Dog friendly'),('Work from home'),('Remote work'),('Parental leave'),('Upskilling'),
('Learning & development'),('Flexible hours'),('Growth opportunities'),('Travel'),('Staff discounts'),('Social events'),('Paid parking'),
('Great culture'),('Woman CEO'),('Start-up company'),('Established company'),('Small company'),('Large company'),('Gym membership');

-- ---------- sample data (password for every user: "password") ----------
SET @pw='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
INSERT INTO users(id,email,phone,phone_verified,password_hash,first_name,last_name) VALUES
(1,'employer@hireswipe.test','9000000001',1,@pw,'Amit','Desai'),
(2,'employer2@hireswipe.test','9000000002',1,@pw,'Sneha','Rao'),
(3,'seeker1@hireswipe.test','9000000003',1,@pw,'Riya','Patel'),
(4,'seeker2@hireswipe.test','9000000004',1,@pw,'Arjun','Mehta'),
(5,'seeker3@hireswipe.test','9000000005',1,@pw,'Neha','Shah'),
(6,'both@hireswipe.test','9000000006',1,@pw,'Karan','Joshi'),
(7,'new@hireswipe.test','9000000007',0,@pw,NULL,NULL);
INSERT INTO subscriptions(user_id,plan,start_date,end_date) SELECT id,'trial',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 14 DAY) FROM users;

INSERT INTO employer_profiles(id,user_id,company_name,contact_phone,company_email,address,latitude,longitude,industry_id,position,employment_type,salary,job_detail) VALUES
(1,1,'Acme Infotech','9000000001','hr@acme.test','Navrangpura, Ahmedabad',23.0366,72.5611,10,'HR Manager','Full time',45000,'We hire developers and testers for our product team.'),
(2,2,'Bright Logistics','9000000002','jobs@bright.test','SG Highway, Ahmedabad',23.0300,72.5100,13,'Operations Head','Full time',30000,'Drivers, warehouse staff and dispatch coordinators.'),
(3,6,'Sunrise Cafe','9000000006','hello@sunrise.test','CG Road, Ahmedabad',23.0330,72.5580,8,'Owner','Part time',18000,'Baristas and kitchen helpers.');

INSERT INTO seeker_profiles(id,user_id,name,age,address,latitude,longitude,nationality,qualification,experience,expected_salary,employment_type,work_type,about) VALUES
(1,3,'Riya Patel',24,'Satellite, Ahmedabad',23.0300,72.5200,'Indian','BCA',2,35000,'Full time','Hybrid','Junior web developer who loves clean UI.'),
(2,4,'Arjun Mehta',29,'Maninagar, Ahmedabad',22.9970,72.6000,'Indian','B.Com',6,28000,'Full time','On-site','Experienced logistics coordinator.'),
(3,5,'Neha Shah',22,'Bopal, Ahmedabad',23.0300,72.4700,'Indian','12th Pass',1,15000,'Casual','On-site','Friendly and quick learner.'),
(4,6,'Karan Joshi',27,'Vastrapur, Ahmedabad',23.0400,72.5300,'Indian','MBA',4,40000,'Full time','Remote','Operations and sales background.');
INSERT INTO seeker_tickets(seeker_id,name) VALUES (1,'Python Certificate'),(2,'Forklift Licence'),(2,'Safety Card'),(3,'Food Handler Card'),(4,'Six Sigma Green Belt');
INSERT INTO seeker_industries(seeker_id,industry_id) VALUES (1,10),(2,13),(3,8),(3,17),(4,18),(4,13);
INSERT INTO seeker_preferences(seeker_id,pref_id) VALUES (1,2),(1,7),(2,8),(3,11),(4,3);

INSERT INTO jobs(id,employer_id,title,description,position,employment_type,job_type,workplace_type,experience_required,salary,address,latitude,longitude) VALUES
(1,1,'PHP Developer','Build and maintain PHP/MySQL web apps.','Developer','Full time','Full time','Hybrid',2,40000,'Navrangpura, Ahmedabad',23.0366,72.5611),
(2,1,'QA Tester','Manual and automated testing.','Tester','Full time','Contract','On-site',1,28000,'Navrangpura, Ahmedabad',23.0366,72.5611),
(3,2,'Delivery Driver','Local deliveries across the city.','Driver','Part time','Casual','On-site',1,18000,'SG Highway, Ahmedabad',23.0300,72.5100),
(4,2,'Warehouse Supervisor','Lead a small warehouse team.','Supervisor','Full time','Full time','On-site',4,32000,'SG Highway, Ahmedabad',23.0300,72.5100),
(5,3,'Barista','Prepare coffee and serve customers.','Barista','Part time','Part time','On-site',0,15000,'CG Road, Ahmedabad',23.0330,72.5580),
(6,3,'Social Media Intern','Manage cafe social pages.','Intern','Part time','Internship','Remote',0,8000,'CG Road, Ahmedabad',23.0330,72.5580);

INSERT INTO invitations(employer_id,seeker_id,job_id,status) VALUES (1,2,2,'pending');
INSERT INTO interests(seeker_id,employer_id,job_id,applied,seeker_interested,employer_interested) VALUES (3,2,3,1,1,0);
INSERT INTO notifications(user_id,role,title,message,type) VALUES
(4,'seeker','New invitation','Acme Infotech invited you to QA Tester.','invitation'),
(2,'employer','New applicant','Neha Shah applied to Delivery Driver.','applicant');
