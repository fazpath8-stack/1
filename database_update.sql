-- Add columns to services table to link with required software
ALTER TABLE services ADD COLUMN requiredSoftwareIds TEXT AFTER category;

-- Add column to users table for designer approval
ALTER TABLE users ADD COLUMN isApproved BOOLEAN NOT NULL DEFAULT FALSE AFTER role;

-- Update existing services with required software IDs
-- Photo/Graphics services
UPDATE services SET requiredSoftwareIds = '1,2,3,15,16' WHERE id = 1; -- Logo Design: Photoshop, Illustrator, InDesign, CorelDRAW, Canva
UPDATE services SET requiredSoftwareIds = '1,2,3,15,16' WHERE id = 2; -- Business Card: Photoshop, Illustrator, InDesign, CorelDRAW, Canva
UPDATE services SET requiredSoftwareIds = '1,2,16' WHERE id = 3; -- Social Media Post: Photoshop, Illustrator, Canva
UPDATE services SET requiredSoftwareIds = '1,2,16' WHERE id = 8; -- Banner Design: Photoshop, Illustrator, Canva

-- Video services
UPDATE services SET requiredSoftwareIds = '4,5,6,7' WHERE id = 4; -- Video Editing: Premiere, After Effects, Final Cut, DaVinci
UPDATE services SET requiredSoftwareIds = '5,4' WHERE id = 5; -- Motion Graphics: After Effects, Premiere

-- UI/UX services
UPDATE services SET requiredSoftwareIds = '8,9,10' WHERE id = 6; -- UI/UX Design: Figma, Sketch, Adobe XD

-- 3D services
UPDATE services SET requiredSoftwareIds = '11,12,13,14' WHERE id = 7; -- 3D Modeling: Blender, Cinema 4D, Maya, 3ds Max

-- Insert more services
INSERT INTO services (name, nameAr, description, descriptionAr, price, category, requiredSoftwareIds, isActive) VALUES
-- Photo/Graphics services
('Brochure Design', 'تصميم بروشور', 'Professional brochure design for marketing materials', 'تصميم بروشور احترافي للمواد التسويقية', 25000, 'photo', '1,2,3', TRUE),
('Flyer Design', 'تصميم فلاير', 'Eye-catching flyer design for events and promotions', 'تصميم فلاير جذاب للفعاليات والعروض الترويجية', 15000, 'photo', '1,2,16', TRUE),
('Poster Design', 'تصميم ملصق', 'Creative poster design for advertising and events', 'تصميم ملصق إبداعي للإعلانات والفعاليات', 18000, 'photo', '1,2,16', TRUE),
('Packaging Design', 'تصميم عبوات', 'Product packaging design with 3D mockups', 'تصميم عبوات المنتجات مع نماذج ثلاثية الأبعاد', 40000, 'photo', '1,2,3,11', TRUE),
('Book Cover Design', 'تصميم غلاف كتاب', 'Professional book cover design for print and digital', 'تصميم غلاف كتاب احترافي للطباعة والنشر الرقمي', 22000, 'photo', '1,2,3', TRUE),
('Menu Design', 'تصميم قائمة طعام', 'Restaurant menu design with elegant layouts', 'تصميم قائمة طعام للمطاعم بتصاميم أنيقة', 20000, 'photo', '1,2,3,16', TRUE),
('Infographic Design', 'تصميم إنفوجرافيك', 'Data visualization and infographic design', 'تصميم إنفوجرافيك وتصور البيانات بشكل جذاب', 18000, 'photo', '1,2,16', TRUE),

-- Video services
('YouTube Video Editing', 'مونتاج فيديو يوتيوب', 'Professional YouTube video editing with effects', 'مونتاج فيديو يوتيوب احترافي مع المؤثرات', 25000, 'video', '4,5,6,7', TRUE),
('Short Video Editing', 'مونتاج فيديو قصير', 'Short form video editing for social media (Reels, TikTok)', 'مونتاج فيديو قصير لوسائل التواصل (ريلز، تيك توك)', 15000, 'video', '4,5,6,7', TRUE),
('Intro/Outro Video', 'فيديو مقدمة/خاتمة', 'Custom intro and outro videos for channels', 'فيديوهات مقدمة وخاتمة مخصصة للقنوات', 20000, 'video', '5,4,11', TRUE),
('Promotional Video', 'فيديو ترويجي', 'Marketing and promotional video production', 'إنتاج فيديو تسويقي وترويجي', 35000, 'video', '4,5,6,7', TRUE),

-- UI/UX services
('Mobile App Design', 'تصميم تطبيق جوال', 'Complete mobile app UI/UX design', 'تصميم واجهة وتجربة مستخدم كاملة لتطبيق جوال', 100000, 'ui', '8,9,10', TRUE),
('Website Design', 'تصميم موقع إلكتروني', 'Responsive website design with modern UI', 'تصميم موقع إلكتروني متجاوب بواجهة عصرية', 80000, 'ui', '8,9,10', TRUE),
('Landing Page Design', 'تصميم صفحة هبوط', 'High-converting landing page design', 'تصميم صفحة هبوط عالية التحويل', 35000, 'ui', '8,9,10,16', TRUE),
('Dashboard Design', 'تصميم لوحة تحكم', 'Admin dashboard and control panel design', 'تصميم لوحة تحكم ولوحة إدارة', 60000, 'ui', '8,9,10', TRUE),

-- 3D services
('Product 3D Modeling', 'نمذجة منتج ثلاثي الأبعاد', '3D product modeling for visualization', 'نمذجة منتج ثلاثي الأبعاد للتصور والعرض', 80000, '3d', '11,12,13,14', TRUE),
('Character 3D Modeling', 'نمذجة شخصية ثلاثية الأبعاد', '3D character modeling and rigging', 'نمذجة شخصية ثلاثية الأبعاد وتجهيزها للحركة', 120000, '3d', '11,12,13', TRUE),
('3D Animation', 'رسوم متحركة ثلاثية الأبعاد', '3D animation for products and characters', 'رسوم متحركة ثلاثية الأبعاد للمنتجات والشخصيات', 150000, '3d', '11,12,13,14', TRUE),
('Architectural Visualization', 'تصور معماري', '3D architectural rendering and visualization', 'تصور وإظهار معماري ثلاثي الأبعاد', 100000, '3d', '11,12,14', TRUE);
