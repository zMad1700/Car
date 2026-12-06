function formatReadableDate(isoValue) {
    if (!isoValue) return '—';
    return new Date(isoValue).toLocaleString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

function applySectionHeader(row, title) {
    row.getCell(1).value = title;
    row.getCell(1).font = { bold: true, size: 11, color: { argb: 'FFFFFFFF' } };
    row.getCell(2).font = { bold: true, size: 11, color: { argb: 'FFFFFFFF' } };
    [1, 2].forEach((col) => {
        row.getCell(col).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FF101D32' },
        };
    });
    row.height = 22;
}

function addMetricRow(sheet, label, value, options = {}) {
    const row = sheet.addRow([label, value]);
    row.getCell(1).font = {
        bold: Boolean(options.bold),
        color: { argb: options.color || 'FF1F2937' },
    };
    row.getCell(2).font = {
        bold: Boolean(options.bold),
        color: { argb: options.color || 'FF101D32' },
    };

    if (options.currency) {
        row.getCell(2).numFmt = '"PHP "#,##0.00;-"PHP "#,##0.00;"PHP "0.00';
        row.getCell(2).alignment = { horizontal: 'right' };
    } else {
        row.getCell(2).alignment = { horizontal: 'right' };
    }

    if (options.highlight) {
        [1, 2].forEach((col) => {
            row.getCell(col).fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: { argb: 'FFF8F5EE' },
            };
        });
    }

    [1, 2].forEach((col) => {
        row.getCell(col).border = {
            bottom: { style: 'thin', color: { argb: 'FFE6E4DD' } },
        };
    });
}

function styleTableHeader(row) {
    row.height = 24;
    row.eachCell((cell) => {
        cell.font = { bold: true, size: 10, color: { argb: 'FFFFFFFF' } };
        cell.fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FF101D32' },
        };
        cell.alignment = { vertical: 'middle', horizontal: 'left' };
    });
}

export async function exportSummaryReportToExcel(summary, options = {}) {
    const ExcelJSModule = await import('exceljs');
    const ExcelJS = ExcelJSModule.default || ExcelJSModule;
    const workbook = new ExcelJS.Workbook();
    workbook.creator = summary.meta?.prepared_by || 'Car Rental Admin';
    workbook.created = new Date();

    const meta = summary.meta || {};
    const bookings = summary.bookings_summary || {};
    const ops = summary.operations_summary || {};
    const finance = summary.financial_summary || {};

    // Sheet 1: Summary Report
    const summarySheet = workbook.addWorksheet('Summary Report');
    summarySheet.columns = [
        { width: 38 },
        { width: 34 },
    ];

    summarySheet.mergeCells('A1:B1');
    const titleCell = summarySheet.getCell('A1');
    titleCell.value = (options.title || '').trim() || `Car Rental Summary Report — ${meta.period_label || 'Selected Period'}`;
    titleCell.font = { bold: true, size: 14, color: { argb: 'FFC6A15B' } };
    titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF101D32' } };
    titleCell.alignment = { vertical: 'middle', horizontal: 'left', indent: 1 };
    summarySheet.getRow(1).height = 30;

    addMetricRow(summarySheet, 'Reporting Period', meta.period_label || 'All Time');
    addMetricRow(summarySheet, 'Date Coverage', meta.date_from || meta.date_to ? `${meta.date_from || 'Start'} to ${meta.date_to || 'Present'}` : 'All Dates');
    addMetricRow(summarySheet, 'Report Basis', meta.basis_label || 'Completed Rentals Only');
    addMetricRow(summarySheet, 'Prepared By', meta.prepared_by || 'System Admin');
    addMetricRow(summarySheet, 'Generated On', formatReadableDate(meta.generated_at));
    if (options.notes?.trim()) {
        addMetricRow(summarySheet, 'Admin Remarks / Notes', options.notes.trim());
    }

    summarySheet.addRow([]);
    applySectionHeader(summarySheet.addRow([]), 'BOOKINGS & OPERATIONS SUMMARY');
    addMetricRow(summarySheet, 'Bookings Included in Basis', bookings.basis_included ?? 0, { bold: true, highlight: true });
    addMetricRow(summarySheet, 'Total Bookings Created in Period', bookings.total ?? 0);
    addMetricRow(summarySheet, 'Completed Bookings', bookings.completed ?? 0);
    addMetricRow(summarySheet, 'Confirmed (Upcoming / Active)', bookings.confirmed ?? 0);
    addMetricRow(summarySheet, 'Pending Confirmation', bookings.pending ?? 0);
    addMetricRow(summarySheet, 'Cancelled Bookings', bookings.cancelled ?? 0);
    addMetricRow(summarySheet, 'Vehicles Released in Period', ops.rentals_released ?? 0);
    addMetricRow(summarySheet, 'Vehicles Returned in Period', ops.rentals_returned ?? 0);
    addMetricRow(summarySheet, 'Currently Overdue Rentals', ops.overdue_active ?? 0);
    addMetricRow(summarySheet, 'Maintenance Logs Started in Period', ops.maintenance_logs ?? 0);

    summarySheet.addRow([]);
    applySectionHeader(summarySheet.addRow([]), 'FINANCIAL SUMMARY (BASIS-FILTERED)');
    addMetricRow(summarySheet, 'Included Payment Transactions', finance.transaction_count ?? 0);
    addMetricRow(summarySheet, 'Deposits Collected', finance.by_type?.deposit ?? 0, { currency: true });
    addMetricRow(summarySheet, 'Rental Balance Collected', finance.by_type?.rental ?? 0, { currency: true });
    addMetricRow(summarySheet, 'Late Return Penalties', finance.by_type?.penalty ?? 0, { currency: true });
    addMetricRow(summarySheet, 'Gross Collections', finance.gross_collected ?? 0, { currency: true, bold: true });
    addMetricRow(summarySheet, 'Less: Refunds Issued', finance.refunds ?? 0, { currency: true, color: 'FFB83B3B' });
    addMetricRow(summarySheet, 'Net Cash Collected', finance.net_cash_collected ?? 0, { currency: true, bold: true, highlight: true });
    addMetricRow(summarySheet, 'Less: Maintenance Expenses', -(finance.maintenance_cost ?? 0), { currency: true, color: 'FFB83B3B' });
    addMetricRow(summarySheet, 'Net Operating Income', finance.net_operating_income ?? 0, { currency: true, bold: true, highlight: true });

    summarySheet.addRow([]);
    applySectionHeader(summarySheet.addRow([]), 'COLLECTIONS BY PAYMENT METHOD');
    addMetricRow(summarySheet, 'Cash', finance.by_method?.cash ?? 0, { currency: true });
    addMetricRow(summarySheet, 'GCash', finance.by_method?.gcash ?? 0, { currency: true });
    addMetricRow(summarySheet, 'Card', finance.by_method?.card ?? 0, { currency: true });

    // Sheet 2: Transactions
    const txSheet = workbook.addWorksheet('Transactions');
    txSheet.columns = [
        { header: 'Receipt #', key: 'receipt_number', width: 22 },
        { header: 'Booking Ref', key: 'booking_ref', width: 20 },
        { header: 'Booking Status', key: 'booking_status', width: 16 },
        { header: 'Customer', key: 'customer', width: 24 },
        { header: 'Vehicle', key: 'vehicle', width: 26 },
        { header: 'Type', key: 'type', width: 12 },
        { header: 'Method', key: 'method', width: 12 },
        { header: 'Paid At', key: 'paid_at', width: 24 },
        { header: 'Amount (PHP)', key: 'amount', width: 18 },
    ];
    styleTableHeader(txSheet.getRow(1));

    (summary.transactions || []).forEach((p) => {
        const row = txSheet.addRow({
            receipt_number: p.receipt_number,
            booking_ref: p.booking?.reference_code || '—',
            booking_status: (p.booking?.status || '—').toUpperCase(),
            customer: p.booking?.customer?.name || '—',
            vehicle: p.booking?.vehicle ? `${p.booking.vehicle.brand} ${p.booking.vehicle.model}` : '—',
            type: (p.type || '').toUpperCase(),
            method: (p.method || '').toUpperCase(),
            paid_at: formatReadableDate(p.paid_at),
            amount: Number(p.amount || 0),
        });
        row.getCell('amount').numFmt = '"PHP "#,##0.00;-"PHP "#,##0.00;"PHP "0.00';
    });

    const txTotalRow = txSheet.addRow({
        paid_at: 'NET CASH COLLECTED',
        amount: Number(finance.net_cash_collected ?? 0),
    });
    txTotalRow.getCell('paid_at').font = { bold: true };
    txTotalRow.getCell('amount').font = { bold: true };
    txTotalRow.getCell('amount').numFmt = '"PHP "#,##0.00;-"PHP "#,##0.00;"PHP "0.00';

    // Sheet 3: Vehicle Performance
    const vehicleSheet = workbook.addWorksheet('Vehicle Performance');
    vehicleSheet.columns = [
        { header: 'Rank', key: 'rank', width: 10 },
        { header: 'Vehicle', key: 'vehicle', width: 30 },
        { header: 'Plate Number', key: 'plate_number', width: 16 },
        { header: 'Category', key: 'category', width: 16 },
        { header: 'Daily Rate (PHP)', key: 'daily_rate', width: 18 },
        { header: 'Rentals (Basis)', key: 'rental_count', width: 16 },
        { header: 'Total Revenue (PHP)', key: 'total_revenue', width: 20 },
    ];
    styleTableHeader(vehicleSheet.getRow(1));

    (summary.top_vehicles || []).forEach((v, idx) => {
        const row = vehicleSheet.addRow({
            rank: `#${idx + 1}`,
            vehicle: v.vehicle,
            plate_number: v.plate_number,
            category: v.category,
            daily_rate: Number(v.daily_rate || 0),
            rental_count: Number(v.rental_count || 0),
            total_revenue: Number(v.total_revenue || 0),
        });
        row.getCell('daily_rate').numFmt = '"PHP "#,##0.00';
        row.getCell('total_revenue').numFmt = '"PHP "#,##0.00';
    });

    const buffer = await workbook.xlsx.writeBuffer();
    const blob = new Blob([buffer], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
    const safeLabel = (meta.period_label || 'report')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_|_$/g, '');
    const filename = `CarRental_Summary_${safeLabel}_${new Date().toISOString().slice(0, 10)}.xlsx`;

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);

    return filename;
}
