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
