# U-EventTrack Fines Discount System

## 📋 Overview

The Fines Discount System allows administrators to apply percentage-based discounts to student fines. Discounts can be applied individually, in bulk, or semester-wide for promotions and special circumstances.

## 💰 Key Features

- ✅ **Percentage-Based Discounts** (0-100%)
- 📅 **Semester Tracking** (1st, 2nd, Summer)
- 🎓 **Academic Year Integration**
- 👥 **Bulk Discount Application**
- 🎯 **Semester-Wide Promotions**
- 📊 **Discount Analytics & Reporting**
- 🔒 **Approval Tracking** (Who approved, when, why)
- 💾 **Original Amount Preservation**

## 🗄️ Database Structure

### Enhanced Fines Table

**New Fields:**
- `academic_year_id` - Links to academic year
- `semester` - Enum: '1st', '2nd', 'summer'
- `original_amount` - Original fine before discount
- `discount_amount` - Amount discounted (₱)
- `discount_percentage` - Discount % (0-100)
- `discount_reason` - Why discount was given
- `discount_approved_by` - User ID who approved
- `discount_applied_at` - Timestamp of discount

**Example:**
```sql
Original Amount: ₱100.00
Discount: 20%
Discount Amount: ₱20.00
Final Amount: ₱80.00
```

## 🔧 Semester System

### Philippine Academic Calendar

```
1st Semester: August - December
2nd Semester: January - May
Summer Term: June - July
```

**Auto-Detection:**
- System automatically determines semester from event date
- Can be manually overridden if needed

## 🚀 Usage

### 1. Apply Individual Discount

```javascript
POST /api/fines/{fine_id}/discount
Authorization: Bearer {token}
Content-Type: application/json

{
  "percentage": 20,
  "reason": "Early payment discount"
}
```

**Response:**
```json
{
  "message": "Discount applied successfully",
  "fine": {
    "id": 123,
    "original_amount": "100.00",
    "discount_percentage": "20.00",
    "discount_amount": "20.00",
    "amount": "80.00",
    "discount_reason": "Early payment discount",
    "discount_approved_by": 2,
    "discount_applied_at": "2026-12-02 10:30:00",
    "discountApprovedBy": {
      "id": 2,
      "name": "Admin User"
    }
  },
  "savings": 20.00
}
```

### 2. Apply Bulk Discount

Apply same discount to multiple fines:

```javascript
POST /api/fines/bulk-discount
Authorization: Bearer {token}
Content-Type: application/json

{
  "fine_ids": [123, 124, 125, 126],
  "percentage": 15,
  "reason": "Batch discount for good attendance"
}
```

**Response:**
```json
{
  "message": "Applied discount to 4 fines",
  "results": {
    "success": 4,
    "failed": 0,
    "errors": []
  }
}
```

### 3. Apply Semester-Wide Discount

Promotional discount for all unpaid fines in a semester:

```javascript
POST /api/fines/semester-discount
Authorization: Bearer {token}
Content-Type: application/json

{
  "semester": "1st",
  "academic_year_id": 3,
  "percentage": 25,
  "reason": "End of semester promotion - 25% off all fines"
}
```

**Response:**
```json
{
  "message": "Applied 25% discount to 50 fines",
  "results": {
    "success": 50,
    "failed": 0,
    "total_savings": 1250.00
  }
}
```

### 4. Remove Discount

```javascript
DELETE /api/fines/{fine_id}/discount
Authorization: Bearer {token}
```

**Response:**
```json
{
  "message": "Discount removed successfully",
  "fine": {
    "id": 123,
    "amount": "100.00",
    "original_amount": "100.00",
    "discount_amount": "0.00"
  }
}
```

### 5. Get Semester Statistics

```javascript
GET /api/fines/semester-statistics?semester=1st&academic_year_id=3
Authorization: Bearer {token}
```

**Response:**
```json
{
  "total_fines": 150,
  "total_amount": "15000.00",
  "total_discounted": "3000.00",
  "total_to_collect": "12000.00",
  "unpaid_count": 100,
  "unpaid_amount": "10000.00",
  "paid_count": 40,
  "paid_amount": "2000.00",
  "waived_count": 10,
  "waived_amount": "1000.00",
  "with_discount_count": 60
}
```

## 📊 Common Discount Scenarios

### Scenario 1: Early Payment Discount

**Promotion**: "Pay within 7 days of fine issuance, get 15% off"

```php
// In a scheduled job or admin action
$recentFines = Fine::unpaid()
    ->where('created_at', '>=', now()->subDays(7))
    ->get();

foreach ($recentFines as $fine) {
    $fine->applyDiscount(15, 'Early payment discount (7 days)', $adminId);
}
```

### Scenario 2: Good Attendance Reward

**Promotion**: "Students with 90%+ attendance get 20% discount on all fines"

```php
$students = Student::whereHas('attendances', function($q) {
    $q->selectRaw('AVG(attendance_percentage) as avg_percentage')
      ->havingRaw('avg_percentage >= 90');
})->get();

$fineIds = Fine::unpaid()
    ->whereIn('student_id', $students->pluck('id'))
    ->pluck('id')
    ->toArray();

FineCalculationService::applyBulkDiscount(
    $fineIds,
    20,
    'Good attendance reward - 90%+ attendance rate',
    $adminId
);
```

### Scenario 3: Semester-End Clearance

**Promotion**: "Pay all 1st semester fines by end of semester, get 30% off"

```php
FineCalculationService::applySemesterDiscount(
    '1st',          // semester
    3,              // academic_year_id
    30,             // percentage
    'Semester-end clearance sale - 30% off all 1st sem fines',
    $adminId
);
```

### Scenario 4: Hardship Discount

**Case**: Student with financial difficulty

```php
$studentFines = Fine::unpaid()
    ->where('student_id', $studentId)
    ->get();

foreach ($studentFines as $fine) {
    $fine->applyDiscount(
        50,
        'Financial hardship - approved with documentation',
        $adminId
    );
}
```

### Scenario 5: First Offense Leniency

**Policy**: "First-time offenders get 10% discount"

```php
$firstTimers = Student::withCount(['fines'])
    ->having('fines_count', '=', 1)
    ->get();

$fineIds = Fine::unpaid()
    ->whereIn('student_id', $firstTimers->pluck('id'))
    ->pluck('id')
    ->toArray();

FineCalculationService::applyBulkDiscount(
    $fineIds,
    10,
    'First offense leniency discount',
    $adminId
);
```

## 📈 Reports & Analytics

### Discount Report Query

```sql
SELECT 
  s.semester,
  COUNT(*) as total_fines,
  SUM(original_amount) as original_total,
  SUM(discount_amount) as total_discounts,
  SUM(amount) as final_total,
  AVG(discount_percentage) as avg_discount_pct,
  COUNT(DISTINCT student_id) as students_benefited
FROM fines
WHERE discount_amount > 0
GROUP BY semester
ORDER BY semester;
```

### Top Discount Recipients

```sql
SELECT 
  s.student_id,
  s.first_name,
  s.last_name,
  COUNT(*) as fines_with_discount,
  SUM(f.discount_amount) as total_savings,
  AVG(f.discount_percentage) as avg_discount
FROM fines f
JOIN students s ON f.student_id = s.id
WHERE f.discount_amount > 0
GROUP BY s.id
ORDER BY total_savings DESC
LIMIT 10;
```

### Discount Effectiveness

```sql
SELECT 
  discount_reason,
  COUNT(*) as times_used,
  SUM(discount_amount) as total_discount_given,
  COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid_after_discount,
  ROUND(
    COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) / COUNT(*) * 100,
    2
  ) as payment_rate_pct
FROM fines
WHERE discount_amount > 0
GROUP BY discount_reason
ORDER BY times_used DESC;
```

## 🎯 Best Practices

### For Administrators

1. **Document All Discounts**
   - Always provide clear reason
   - Maintain consistency in discount policies
   - Review discount effectiveness periodically

2. **Set Clear Policies**
   ```
   Early Payment: 15% (within 7 days)
   Mid-Semester: 10% (before semester ends)
   Financial Hardship: Up to 50% (with documentation)
   First Offense: 10%
   Good Attendance (90%+): 20%
   ```

3. **Monitor Discount Usage**
   - Track total discounts given per semester
   - Ensure budget allows for discounts
   - Review if discounts increase payment rates

4. **Avoid Discount Abuse**
   - Set maximum discount per student per semester
   - Require approval for discounts >30%
   - Audit discount patterns regularly

### For Financial Planning

1. **Budget for Discounts**
   ```
   Expected Fines: ₱100,000
   Projected Discounts (15%): ₱15,000
   Net Collection: ₱85,000
   ```

2. **Track Collection Rates**
   - Compare payment rates with/without discounts
   - Measure discount ROI (return on investment)
   - Adjust policies based on data

## 🔒 Business Rules

### Discount Restrictions

```php
// In Fine model
public function applyDiscount($percentage, $reason, $approvedBy)
{
    // Rule 1: Can only discount unpaid fines
    if ($this->payment_status !== 'unpaid') {
        throw new Exception('Cannot discount paid/waived fine');
    }
    
    // Rule 2: Percentage must be 0-100
    if ($percentage < 0 || $percentage > 100) {
        throw new Exception('Discount must be 0-100%');
    }
    
    // Rule 3: Cannot discount twice (remove first)
    if ($this->hasDiscount()) {
        $this->removeDiscount();
    }
    
    // Apply discount...
}
```

### Automatic Discount Removal

**When fine is paid/waived:**
- Discount information preserved for records
- Cannot modify discount after payment

**When fine is modified:**
- If original amount changes, recalculate discount

## 📱 Student View

### Mobile App Display

```jsx
<View style={styles.fineCard}>
  <Text style={styles.fineAmount}>
    {fine.original_amount > fine.amount && (
      <>
        <Text style={styles.strikethrough}>₱{fine.original_amount}</Text>
        <Text style={styles.discount}>
          {' '}-{fine.discount_percentage}% OFF
        </Text>
      </>
    )}
    <Text style={styles.finalAmount}>₱{fine.amount}</Text>
  </Text>
  
  {fine.discount_reason && (
    <Text style={styles.discountReason}>
      💰 {fine.discount_reason}
    </Text>
  )}
  
  {fine.hasDiscount() && (
    <Text style={styles.savings}>
      You saved ₱{fine.discount_amount}!
    </Text>
  )}
</View>
```

### Student Benefits Communication

```
📢 DISCOUNT ALERT!

Your fine has been reduced by 20%!

Original: ₱100.00
Discount: -₱20.00
You Pay: ₱80.00

Reason: Early payment discount

✅ Pay now to keep this discount!
Discount expires: Dec 15, 2026
```

## 🔄 Integration with Payment System

### Payment with Discount

```javascript
// When student pays
POST /api/fines/{fine_id}/pay

// System records:
{
  "original_amount": 100.00,
  "discount_amount": 20.00,
  "amount_paid": 80.00,
  "payment_status": "paid",
  "paid_at": "2026-12-02 15:30:00"
}

// Receipt shows:
// Fine #123
// Original Amount: ₱100.00
// Discount (20%): -₱20.00
// Amount Paid: ₱80.00
// You Saved: ₱20.00
```

## 📊 Sample Reports

### Monthly Discount Report

```
U-EventTrack Discount Report
December 2026 - 1st Semester

Total Fines Issued: 150 fines, ₱15,000.00
Fines with Discounts: 60 fines (40%)
Total Discounts Given: ₱3,000.00
Average Discount: 20%

Collection Summary:
- Original Total: ₱15,000.00
- After Discounts: ₱12,000.00
- Collected (Paid): ₱9,000.00
- Outstanding: ₱3,000.00

Collection Rate:
- With Discount: 75% paid
- Without Discount: 60% paid
- Improvement: +15%

Top Discount Reasons:
1. Early payment (25 fines, ₱500 saved)
2. Good attendance (20 fines, ₱800 saved)
3. First offense (15 fines, ₱150 saved)

ROI Analysis:
- Discounts Given: ₱3,000
- Additional Collections: ₱2,250
- Net Cost: ₱750
- Benefit: Improved payment culture
```

---

**Version**: 1.0  
**Last Updated**: December 2026  
**Maintained by**: U-EventTrack Development Team
