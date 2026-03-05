-- sql/seed.sql

-- Default Admin User
-- Email: admin@school.edu
-- Password: admin123
INSERT INTO users (username, email, password, role) VALUES 
('Admin User', 'admin@school.edu', '$2y$10$TNv8rgZ5yxRgCDiqu1H35FU.dJu9xQRnyq1H35FU.dJu9xQRny', 'admin');

-- Default Teacher User
-- Email: teacher@school.edu
-- Password: teacher123
INSERT INTO users (username, email, password, role) VALUES 
('John Doe', 'teacher@school.edu', '$2y$10$eyoxwc4CPYCqjeMqPCqjeMqPCqjeMqPCqjeMqPCqjeMqPCqjeM', 'teacher');
