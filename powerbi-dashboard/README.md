<p align="center"><a href="#english">English</a> · <a href="#arabic">العربية</a></p>

<a id="english"></a>

# Dhahran Municipality KPI Dashboard 2026 (Power BI)

I was asked to build a dashboard that measures departmental performance. I applied it to the 2026 data of the Development Control and Compliance Department, which tracks three indicators: inspection visits, transactions, and resolved visual-distortion cases.

## Steps

1. **Excel:** entered the monthly data from January to December and reshaped it into a single table of five columns (department, month, month number, indicator, value), giving 36 rows.
2. **Data review:** noticed that April's values matched July's and October's matched December's, and reported this to my supervisor before the data was approved.
3. **SharePoint:** named the table `tblCompliance` and uploaded the file to a dedicated training folder, creating a single source that the department can update monthly.
4. **Power BI:** designed the dashboard in Power BI for the web, as Power BI Desktop does not run on macOS.
5. **Connection:** created the report directly from the SharePoint file link through Power Query, rather than uploading a separate copy.
6. **Live pin:** pinned the report page to a dashboard named "Dhahran Municipality Indicators - Live".
7. **Sharing:** created an internal link to the dashboard and sent it to my supervisor.

## Problem solved

Months appeared in alphabetical order rather than calendar order. Prefixing each month with its number (01 January, 02 February, and so on) restored the correct order.

## Screenshots

| | |
|---|---|
| ![Data table in Excel](screenshots/1-excel-table.png) | ![Selecting the table in Power Query](screenshots/2-power-query.png) |
| Data table in Excel | Selecting the table in Power Query |
| ![Final dashboard](screenshots/3-dashboard.png) | ![Live pin](screenshots/4-live-pin.png) |
| Final dashboard | Live pin to a dashboard |

**Tools:** Excel, SharePoint, Power BI (web), Power Query

---

<a id="arabic"></a>

<div dir="rtl" align="right">

# لوحة مؤشرات بلدية الظهران 2026 (Power BI)

كُلّفت ببناء لوحة لقياس أداء الإدارات، وطبقتها على بيانات إدارة ضبط التنمية والامتثال لعام 2026م، وتتضمن ثلاثة مؤشرات: الزيارات الرقابية، والمعاملات، ومعالجة التشوهات البصرية.

## خطوات التنفيذ

1. **Excel:** أدخلت البيانات الشهرية من يناير إلى ديسمبر، ورتبتها في جدول واحد من خمسة أعمدة (الإدارة، والشهر، ورقم الشهر، والمؤشر، والقيمة)، فبلغ عدد الصفوف 36 صفًا.
2. **مراجعة البيانات:** لاحظت تطابق قيم أبريل مع يوليو، وقيم أكتوبر مع ديسمبر، فأبلغت المشرف قبل اعتماد البيانات.
3. **SharePoint:** سميت الجدول `tblCompliance` ورفعت الملف إلى مجلد خاص بالتدريب، ليكون مصدرًا واحدًا تحدّثه الإدارة شهريًا.
4. **Power BI:** صممت اللوحة باستخدام نسخة الويب، لأن برنامج Power BI Desktop لا يعمل على أجهزة Mac.
5. **الربط:** أنشأت التقرير من رابط الملف على SharePoint مباشرة عن طريق Power Query، بدلًا من رفع نسخة منفصلة.
6. **التثبيت المباشر:** ثبّتُّ صفحة التقرير في لوحة معلومات باسم «مؤشرات بلدية الظهران - مباشر».
7. **المشاركة:** أنشأت رابطًا داخليًا للوحة وأرسلته إلى المشرف.

## مشكلة واجهتها وحلها

ظهرت الأشهر مرتبة أبجديًا لا وفق ترتيب السنة، فأضفت رقم الشهر قبل اسمه (01 يناير، 02 فبراير، وهكذا) فظهرت بالترتيب الصحيح.

## الصور

| | |
|---|---|
| ![جدول البيانات في Excel](screenshots/1-excel-table.png) | ![اختيار الجدول في Power Query](screenshots/2-power-query.png) |
| جدول البيانات في Excel | اختيار الجدول في Power Query |
| ![اللوحة النهائية](screenshots/3-dashboard.png) | ![التثبيت المباشر](screenshots/4-live-pin.png) |
| اللوحة النهائية | التثبيت المباشر في لوحة المعلومات |

**الأدوات:** Excel وSharePoint وPower BI (نسخة الويب) وPower Query

</div>
