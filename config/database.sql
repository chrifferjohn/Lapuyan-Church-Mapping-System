-- Create church_services table
CREATE TABLE IF NOT EXISTS church_services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    church_id INT NOT NULL,
    service_name VARCHAR(255) NOT NULL,
    service_day VARCHAR(50) NOT NULL,
    service_time TIME NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (church_id) REFERENCES churches(id) ON DELETE CASCADE
);

-- Create church_ministries table
CREATE TABLE IF NOT EXISTS church_ministries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    church_id INT NOT NULL,
    ministry_name VARCHAR(255) NOT NULL,
    description TEXT,
    leader_name VARCHAR(255),
    contact_number VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (church_id) REFERENCES churches(id) ON DELETE CASCADE
); 