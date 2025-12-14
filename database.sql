-- Create database
CREATE DATABASE IF NOT EXISTS creativesaudi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE creativesaudi;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    openId VARCHAR(64) NOT NULL UNIQUE,
    name TEXT,
    email VARCHAR(320) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    loginMethod VARCHAR(64),
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    userType ENUM('client', 'designer') NOT NULL,
    firstName VARCHAR(100),
    lastName VARCHAR(100),
    username VARCHAR(100),
    phoneNumber VARCHAR(20),
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    lastSignedIn TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Design software table
CREATE TABLE IF NOT EXISTS designSoftware (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    nameAr VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Designer software junction table
CREATE TABLE IF NOT EXISTS designerSoftware (
    id INT AUTO_INCREMENT PRIMARY KEY,
    designerId INT NOT NULL,
    softwareId INT NOT NULL,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (designerId) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (softwareId) REFERENCES designSoftware(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Services table
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    nameAr VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    descriptionAr TEXT NOT NULL,
    price INT NOT NULL,
    category VARCHAR(50) NOT NULL,
    imageUrl VARCHAR(500),
    isActive BOOLEAN NOT NULL DEFAULT TRUE,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Payment methods table
CREATE TABLE IF NOT EXISTS paymentMethods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clientId INT NOT NULL,
    cardHolderName VARCHAR(100) NOT NULL,
    cardNumberLast4 VARCHAR(4) NOT NULL,
    expiryMonth VARCHAR(2) NOT NULL,
    expiryYear VARCHAR(4) NOT NULL,
    isDefault BOOLEAN NOT NULL DEFAULT FALSE,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (clientId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clientId INT NOT NULL,
    serviceId INT NOT NULL,
  `designerId` INT,
  `isRated` BOOLEAN NOT NULL DEFAULT FALSE,
    status ENUM('pending', 'assigned', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    price INT NOT NULL,
    description TEXT NOT NULL,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completedAt TIMESTAMP NULL,
    FOREIGN KEY (clientId) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (serviceId) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (designerId) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Order files table
CREATE TABLE IF NOT EXISTS orderFiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    fileName VARCHAR(255) NOT NULL,
    fileUrl VARCHAR(500) NOT NULL,
    fileKey VARCHAR(500) NOT NULL,
    fileType VARCHAR(100),
    uploadedBy INT NOT NULL,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orderId) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (uploadedBy) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Deliverables table
CREATE TABLE IF NOT EXISTS deliverables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    fileName VARCHAR(255) NOT NULL,
    fileUrl VARCHAR(500) NOT NULL,
    fileKey VARCHAR(500) NOT NULL,
    fileType VARCHAR(100),
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orderId) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Messages table
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    senderId INT NOT NULL,
    receiverId INT NOT NULL,
    content TEXT NOT NULL,
    isRead BOOLEAN NOT NULL DEFAULT FALSE,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orderId) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (senderId) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiverId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Password reset tokens table
CREATE TABLE IF NOT EXISTS passwordResetTokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
  `expiresAt` TIMESTAMP NOT NULL,
  `used` BOOLEAN NOT NULL DEFAULT FALSE,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





-- Tables for new features
CREATE TABLE IF NOT EXISTS ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    clientId INT NOT NULL,
    designerId INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orderId) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (clientId) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (designerId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    orderId INT,
    type VARCHAR(50) NOT NULL, -- e.g., 'orderAccepted', 'newMessage', 'orderCompleted'
    message TEXT NOT NULL,
    isRead BOOLEAN NOT NULL DEFAULT FALSE,
    createdAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (orderId) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert design software data
INSERT INTO designSoftware (name, nameAr, category) VALUES
('Adobe Photoshop', 'أدوبي فوتوشوب', 'photo'),
('Adobe Illustrator', 'أدوبي إليستريتور', 'photo'),
('Adobe InDesign', 'أدوبي إن ديزاين', 'photo'),
('Adobe Premiere Pro', 'أدوبي بريمير برو', 'video'),
('Adobe After Effects', 'أدوبي أفتر إفكتس', 'video'),
('Final Cut Pro', 'فاينال كت برو', 'video'),
('DaVinci Resolve', 'دافنشي ريزولف', 'video'),
('Figma', 'فيجما', 'ui'),
('Sketch', 'سكيتش', 'ui'),
('Adobe XD', 'أدوبي إكس دي', 'ui'),
('Blender', 'بلندر', '3d'),
('Cinema 4D', 'سينما فور دي', '3d'),
('Maya', 'مايا', '3d'),
('3ds Max', 'ثري دي إس ماكس', '3d'),
('CorelDRAW', 'كوريل درو', 'photo'),
('Canva', 'كانفا', 'photo');

-- Insert services data
INSERT INTO services (name, nameAr, description, descriptionAr, price, category, isActive) VALUES
('Logo Design', 'تصميم شعار', 'Professional logo design for your brand identity', 'تصميم شعار احترافي لهوية علامتك التجارية', 50000, 'photo', TRUE),
('Business Card Design', 'تصميم بطاقة عمل', 'Custom business card design with modern aesthetics', 'تصميم بطاقة عمل مخصصة بجماليات عصرية', 15000, 'photo', TRUE),
('Social Media Post Design', 'تصميم منشور لوسائل التواصل', 'Eye-catching social media graphics for your campaigns', 'رسومات جذابة لوسائل التواصل الاجتماعي لحملاتك', 8000, 'photo', TRUE),
('Video Editing', 'مونتاج فيديو', 'Professional video editing with effects and transitions', 'مونتاج فيديو احترافي مع المؤثرات والانتقالات', 30000, 'video', TRUE),
('Motion Graphics', 'موشن جرافيك', 'Animated graphics and visual effects for videos', 'رسومات متحركة ومؤثرات بصرية للفيديوهات', 45000, 'video', TRUE),
('UI/UX Design', 'تصميم واجهة المستخدم', 'User interface and experience design for apps and websites', 'تصميم واجهة وتجربة المستخدم للتطبيقات والمواقع', 80000, 'ui', TRUE),
('3D Modeling', 'نمذجة ثلاثية الأبعاد', '3D models for products, characters, and environments', 'نماذج ثلاثية الأبعاد للمنتجات والشخصيات والبيئات', 100000, '3d', TRUE),
('Banner Design', 'تصميم بانر', 'Web banners and advertising graphics', 'بانرات الويب والرسومات الإعلانية', 12000, 'photo', TRUE);
