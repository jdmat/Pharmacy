PHARMAFORECAST - How to run (XAMPP)

1. Extract the "pharma" folder into C:\xampp\htdocs\
2. Open the XAMPP Control Panel and start Apache and MySQL.
3. Go to http://localhost/phpmyadmin > Import > choose pharma/database.sql > Import.
   (Warning: this deletes and recreates pharma_db.)
4. Open http://localhost/pharma/
5. In Visual Studio Code: File > Open Folder > C:\xampp\htdocs\pharma

TEST ACCOUNTS (change these passwords before real use)
  Admin      admin@pharma.com       Admin@123
  Pharmacist pharmacist@pharma.com  Pharma@123
  Customer   customer@pharma.com    Customer@123
  Supplier   supplier@pharma.com    Supplier@123

SUPPLIER APP ON A PHONE
1. Connect the phone and computer to the same Wi-Fi.
2. On the computer, run "ipconfig" in Command Prompt and note the IPv4 Address.
3. On the phone, open http://IPv4-ADDRESS/pharma/supplier/
4. Chrome menu > Add to Home screen.
   If it does not load, allow Apache in Windows Firewall (Private network).

NEW FEATURES
- Medicine photos: log in as Pharmacist > Medicine List > Edit > Photo.
  Keep the "uploads" folder when you update the system.
- Dark mode button in the sidebar.
- My Profile page for changing your name and password.

NOTES
- The supplier app is a mobile web app, not an APK.
- Notifications work while the app is open (checks every 10 seconds).
- The chatbot is rule-based and answers from the database.
- Medicines, prices, sales and medicine information are sample data. Have a pharmacist verify them.
- If your MySQL has a password, change DB_PASS in config.php.
- The chatbot's emergency number is 911 (Philippines).
