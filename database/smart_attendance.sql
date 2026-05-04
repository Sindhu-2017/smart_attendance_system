CREATE DATABASE IF NOT EXISTS smart_attendance;
USE smart_attendance;
CREATE TABLE IF NOT EXISTS departments (
    DeptID INT AUTO_INCREMENT PRIMARY KEY,
    DeptName VARCHAR(100) NOT NULL UNIQUE
);
ALTER TABLE departments
ADD COLUMN Degree ENUM('UG','PG') NOT NULL AFTER DeptID;
ALTER TABLE departments ADD COLUMN DeptCode VARCHAR(5) NOT NULL AFTER DeptName;


ALTER TABLE departments
ADD COLUMN DeptType ENUM('Aided','Unaided') NOT NULL AFTER DeptName;
ALTER TABLE departments
ADD UNIQUE KEY uniq_dept (Degree, DeptType, DeptName);
CREATE TABLE faculty (
    FacultyID VARCHAR(20) PRIMARY KEY,   -- stores CT001, CS002, etc.
    Name VARCHAR(100) NOT NULL,
    Email VARCHAR(100) NOT NULL,
    Degree VARCHAR(20) NOT NULL,
    Department VARCHAR(100) NOT NULL,
    Phone VARCHAR(20) NOT NULL,
    Role ENUM('Tutor','Department Staff') NOT NULL
);
ALTER TABLE faculty
ADD COLUMN DeptType ENUM('Aided','Unaided') NOT NULL
AFTER Degree;

CREATE TABLE IF NOT EXISTS students (
    StudentID INT AUTO_INCREMENT PRIMARY KEY,
    RegNo VARCHAR(50) NOT NULL UNIQUE,
    Name VARCHAR(150) NOT NULL,
    Degree VARCHAR(20) NOT NULL,
    Department VARCHAR(150) NOT NULL,
    Year INT NOT NULL,
    Photo VARCHAR(255)
);
ALTER TABLE students
ADD COLUMN JoiningYear INT NOT NULL AFTER RegNo;
ALTER TABLE students
ADD COLUMN DeptType ENUM('Aided','Unaided') NOT NULL AFTER Degree;

CREATE TABLE IF NOT EXISTS classrooms (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    RoomNo VARCHAR(50) NOT NULL,
    Degree VARCHAR(20) NOT NULL,
    Department VARCHAR(150) NOT NULL,
    Year INT NOT NULL,
    Latitude DOUBLE NOT NULL,
    Longitude DOUBLE NOT NULL
);
ALTER TABLE classrooms
ADD COLUMN DeptType ENUM('Aided','Unaided') NOT NULL
AFTER Degree;
CREATE TABLE IF NOT EXISTS subjects (
    SubjectID INT AUTO_INCREMENT PRIMARY KEY,
    SubjectCode VARCHAR(50),
    SubjectName VARCHAR(150),
    Department VARCHAR(100),
    Semester VARCHAR(20)
);
CREATE TABLE IF NOT EXISTS subject_teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,

    degree VARCHAR(20),                        -- UG / PG
    department VARCHAR(100) NOT NULL,
    year VARCHAR(20) NOT NULL,
    batch VARCHAR(20),

    subject_name VARCHAR(200) NOT NULL,
    subject_code VARCHAR(50),
    semester VARCHAR(20),

    teacher_degree VARCHAR(20),
    teacher_department VARCHAR(100),
    teacher_id VARCHAR(50) NOT NULL,
    teacher_name VARCHAR(200),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE subject_teachers ADD tutor_id VARCHAR(50);




CREATE TABLE IF NOT EXISTS day_order (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL UNIQUE,
    day_order ENUM('I','II','III','IV','V','VI') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department VARCHAR(100) NOT NULL,
    year VARCHAR(20) NOT NULL,
    batch ENUM('8to1','10to4') NOT NULL,
    day_order ENUM('I','II','III','IV','V','VI') NOT NULL,
    hour INT NOT NULL,
    subject_name VARCHAR(200) NOT NULL,
    subject_code VARCHAR(50),
    teacher_id INT NOT NULL,
    teacher_name VARCHAR(200),
    UNIQUE KEY uniq_tt (department, year, batch, day_order, hour)
);

CREATE TABLE qr_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,

    teacher_id INT NOT NULL,
    timetable_id INT NOT NULL,

    department VARCHAR(100),
    year VARCHAR(20),
    batch ENUM('8to1','10to4'),
    day_order ENUM('I','II','III','IV','V','VI'),
    hour INT,

    subject_name VARCHAR(200),
    subject_code VARCHAR(50),

    qr_token VARCHAR(255) NOT NULL,
    qr_path VARCHAR(255) NOT NULL,

    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS attendance (
    AttendanceID INT AUTO_INCREMENT PRIMARY KEY,
    StudentID INT,
    QRSessionID INT,
    Date DATE,
    Time TIME,
    Status VARCHAR(20),
    VerifiedBy VARCHAR(50),
    FaceVerified BOOLEAN DEFAULT 0
);
CREATE TABLE IF NOT EXISTS logs (
    LogID INT AUTO_INCREMENT PRIMARY KEY,
    Event VARCHAR(255),
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE timetable MODIFY teacher_id VARCHAR(20) NOT NULL;
ALTER TABLE qr_sessions MODIFY teacher_id VARCHAR(20) NOT NULL;


ALTER TABLE timetable ADD classroom_id INT NULL;
ALTER TABLE qr_sessions 
ADD classroom_lat DOUBLE,
ADD classroom_long DOUBLE,
ADD classroom_radius INT DEFAULT 40;

ALTER TABLE attendance ADD COLUMN SelfiePath VARCHAR(255) NULL, ADD COLUMN LocationLat DOUBLE NULL, ADD COLUMN LocationLong DOUBLE NULL, ADD COLUMN LocationVerified TINYINT(1) DEFAULT 0;





ALTER TABLE timetable 
MODIFY classroom_id VARCHAR(50) NULL;
ALTER TABLE timetable ADD classroom_ref INT NULL;

ALTER TABLE attendance ADD COLUMN DistanceMeters INT NULL;
UPDATE qr_sessions
SET classroom_radius = 400
WHERE classroom_radius < 400;
CREATE TABLE department_heads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department VARCHAR(100) NOT NULL,
    faculty_id VARCHAR(20) NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    UNIQUE KEY uniq_active_hod (department, is_active)
);
CREATE TABLE substitute_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    timetable_id INT NOT NULL,
    date DATE NOT NULL,
    hour INT NOT NULL,
    original_faculty_id VARCHAR(20) NOT NULL,
    substitute_faculty_id VARCHAR(20) NOT NULL,
    assigned_by VARCHAR(20) NOT NULL,
    assigned_role ENUM('Tutor','HoD') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_sub (timetable_id, date, hour)
);
CREATE TABLE class_tutors (
    id INT AUTO_INCREMENT PRIMARY KEY,

    degree VARCHAR(20) NOT NULL,
    department VARCHAR(100) NOT NULL,
    year INT NOT NULL,

    faculty_id VARCHAR(20) NOT NULL,

    tutor_priority TINYINT NOT NULL
        COMMENT '1 = Primary Tutor, 2 = Secondary Tutor',

    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    /* One primary OR secondary tutor per class */
    UNIQUE KEY uniq_class_priority (
        degree,
        department,
        year,
        tutor_priority
    ),

    /* Same faculty cannot be tutor twice */
    UNIQUE KEY uniq_faculty (faculty_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_0900_ai_ci;


CREATE TABLE faculty_hour_swaps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    day_order ENUM('I','II','III','IV','V','VI') NOT NULL,

    timetable_id_1 INT NOT NULL,
    faculty_id_1 VARCHAR(20) NOT NULL,

    timetable_id_2 INT NOT NULL,
    faculty_id_2 VARCHAR(20) NOT NULL,

    reason VARCHAR(255),
    created_by VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE faculty_compensation (
    id INT AUTO_INCREMENT PRIMARY KEY,

    from_date DATE NOT NULL,
    to_date DATE NOT NULL,

    timetable_id INT NOT NULL,

    from_faculty_id VARCHAR(20) NOT NULL,
    to_faculty_id VARCHAR(20) NOT NULL,

    status ENUM('PENDING','APPLIED') DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE students
ADD COLUMN Status ENUM('Active','Inactive') DEFAULT 'Active' AFTER Year;
ALTER TABLE students
ADD COLUMN InactiveReason ENUM('Lack of Attendance','Discontinued') NULL
AFTER Status;

CREATE TABLE face_datasets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    regno VARCHAR(50) NOT NULL,
    image_count INT DEFAULT 0,
    trained TINYINT(1) DEFAULT 0,
    model_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_student (student_id)
);
ALTER TABLE face_datasets
ADD COLUMN last_updated DATETIME NULL AFTER model_path;

ALTER TABLE faculty_hour_swaps
ADD UNIQUE KEY uniq_swap_1 (timetable_id_1, date);

ALTER TABLE faculty_hour_swaps
ADD UNIQUE KEY uniq_swap_2 (timetable_id_2, date);
CREATE TABLE academic_calendar (
    id INT AUTO_INCREMENT PRIMARY KEY,

    academic_year VARCHAR(20) NOT NULL,        -- 2025-2026
    semester ENUM('Odd','Even') NOT NULL,

    semester_start DATE NOT NULL,
    semester_end DATE NOT NULL,

    working_days INT DEFAULT 0,

    is_active TINYINT(1) DEFAULT 0,

    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_year_sem (academic_year, semester)
);
CREATE TABLE academic_holidays (
    id INT AUTO_INCREMENT PRIMARY KEY,

    academic_calendar_id INT NOT NULL,

    holiday_date DATE NOT NULL,
    reason VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_leave (academic_calendar_id, holiday_date),

    FOREIGN KEY (academic_calendar_id)
    REFERENCES academic_calendar(id)
    ON DELETE CASCADE
);
ALTER TABLE students 
MODIFY COLUMN Status ENUM('Active', 'Inactive', 'Waiting') DEFAULT 'Active';