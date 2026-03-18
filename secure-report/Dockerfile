# 1. เลือกใช้ Official Image และระบุเวอร์ชันที่แน่นอน (A08 Prevention)
FROM php:8.2.30-apache

# 2. ติดตั้งส่วนขยายที่จำเป็นผ่านช่องทางที่ปลอดภัย
RUN docker-php-ext-install pdo pdo_mysql

# 3. ตั้งค่าสิทธิ์การเข้าถึงไฟล์ให้ปลอดภัย (Least Privilege)
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/ \
    && chmod -R 755 /var/www/html/

# 4. ปิดการแสดงผลข้อมูล Server (Server Tokens)
RUN echo "ServerTokens Prod" >> /etc/apache2/apache2.conf \
    && echo "ServerSignature Off" >> /etc/apache2/apache2.conf