# 🌱 Seeder Quick Reference

## Run All Seeders
```bash
cd backend
php artisan db:seed
```

---

## 🔐 Login Credentials

### Admin Dashboard
```
Email: admin@ueventtrack.online
Password: admin123
```

### USG Officers
```
Email: president@gmail.com (or other officers)
Password: password123
```

### Students (Mobile App)
```
Email: juan.delacruz@gmail.com (or any from list)
Password: password123
```

---

## 📊 What Gets Created

| Type | Count | Details |
|------|-------|---------|
| Admins/Officers | 6 | System admin + 5 USG officers |
| Students | 30 | All with @gmail.com addresses |
| Events | 5 | Including USG Meeting for Acquaintance |

---

## 🎯 Main Event Details

**USG Meeting for Acquaintance**
- Date: 3 days from now
- Time: 2:00 PM - 5:00 PM
- Venue: Main Gymnasium
- Check-in: 1:30 PM - 2:30 PM
- GPS Required: Yes (100m radius)
- Barcode: EVENT-{id}

---

## 👥 Sample Students by Course

| Course | Count | Full Name |
|--------|-------|-----------|
| BSIT | 6 | Information Technology |
| BSCpE | 5 | Computer Engineering |
| BSHM | 4 | Hotel Management |
| BSPolSci | 3 | Political Science |
| BSCrim | 3 | Criminology |
| BSEd | 2 | Education |
| BSTM | 2 | Tourism Management |
| BSEntrep | 2 | Entrepreneurship |
| BSFI | 3 | Financial Management |

---

## 🔄 Reset & Re-seed

```bash
# Fresh migration + seed (deletes all data!)
php artisan migrate:fresh --seed

# Just re-seed (may cause duplicates)
php artisan db:seed
```

---

## ✅ Quick Tests

### 1. Admin Login
- Go to dashboard
- Login with admin credentials
- Check: 25 students, 5 events shown

### 2. Student Login
- Open mobile app
- Login: juan.delacruz@gmail.com / password123
- Check: Dashboard loads with events

### 3. View Events
- Navigate to Events page
- Find: "USG Meeting for Acquaintance"
- Check: Barcode displays

---

## 📝 All Student Emails

```
juan.delacruz@gmail.com
maria.santos@gmail.com
pedro.reyes@gmail.com
ana.garcia@gmail.com
jose.cruz@gmail.com
rosa.mendoza@gmail.com
miguel.torres@gmail.com
sofia.ramos@gmail.com
carlos.flores@gmail.com
isabel.gomez@gmail.com
rafael.morales@gmail.com
elena.castillo@gmail.com
luis.hernandez@gmail.com
carmen.lopez@gmail.com
ricardo.perez@gmail.com
gloria.rivera@gmail.com
manuel.diaz@gmail.com
patricia.jimenez@gmail.com
fernando.navarro@gmail.com
laura.vazquez@gmail.com
gabriel.ortiz@gmail.com
lucia.ruiz@gmail.com
antonio.mendez@gmail.com
diana.castro@gmail.com
enrique.ramirez@gmail.com
beatriz.santiago@gmail.com
roberto.cruz@gmail.com
melissa.fernandez@gmail.com
daniel.aquino@gmail.com
angelica.bautista@gmail.com
```

**All use password:** `password123`

---

## 🎓 Event Barcodes

After seeding, events will have IDs:
- **EVENT-1** = USG Meeting for Acquaintance
- **EVENT-2** = Campus Leadership Summit
- **EVENT-3** = General Assembly
- **EVENT-4** = Sports Fest
- **EVENT-5** = Tree Planting

Print/display these barcodes at venues for check-in.

---

**Need more details?** See `SEEDER_GUIDE.md`
