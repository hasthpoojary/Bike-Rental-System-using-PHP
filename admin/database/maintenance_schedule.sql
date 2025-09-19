-- Create maintenance schedule table
CREATE TABLE IF NOT EXISTS maintenance_schedule (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bike_id INT NOT NULL,
    scheduled_date DATETIME NOT NULL,
    notes TEXT,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (bike_id) REFERENCES bikes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4; 