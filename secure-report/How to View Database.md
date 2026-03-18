1.คำสั่งเพื่อมุดเข้าไปในเครื่อง Database: 
docker exec -it secure-report-db-1 mariadb -u root -p
จะมีให้ใส่รหัส 
รหัส: root_password
2. USE secure_platform_db;   -- เลือกฐานข้อมูล
3. SHOW TABLES;              -- ดูว่ามีตารางครบไหม
4. SELECT * FROM users;      -- ดูข้อมูลในตาราง user
5. EXIT;                     -- ออกจากระบบ