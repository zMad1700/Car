import { exportSummaryReportToExcel } from './exportSummaryExcel';

function formatMoney(value) {
    return Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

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

function buildFilename(summary, ext) {
    const meta = summary.meta || {};
    const slugPeriod = (meta.period_label || meta.period || 'summary')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/(^-|-$)/g, '');
    const todayStamp = new Date().toISOString().slice(0, 10);
    return `CarRental-Report-${slugPeriod}-${todayStamp}.${ext}`;
}

function triggerDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

function csvCell(value) {
    const str = String(value ?? '');
    if (/[",\r\n]/.test(str)) {
        return `"${str.replace(/"/g, '""')}"`;
    }
    return str;
}

export async function exportSummaryReportToCsv(summary, options = {}) {
    const meta = summary.meta || {};
    const bookings = summary.bookings_summary || {};
    const ops = summary.operations_summary || {};
    const finance = summary.financial_summary || {};
    const title = (options.title || '').trim() || `Car Rental Summary Report — ${meta.period_label || 'Selected Period'}`;

    const rows = [
        [title],
        ['Reporting Period', meta.period_label || 'All Time'],
        ['Date Coverage', meta.date_from || meta.date_to ? `${meta.date_from || 'Start'} to ${meta.date_to || 'Present'}` : 'All Dates'],
        ['Report Basis', meta.basis_label || 'Completed Rentals Only'],
        ['Prepared By', meta.prepared_by || 'System Admin'],
        ['Generated On', formatReadableDate(meta.generated_at)],
    ];

    if (options.notes?.trim()) {
        rows.push(['Admin Remarks', options.notes.trim()]);
    }

    rows.push(
        [],
        ['BOOKINGS & OPERATIONS SUMMARY', 'Value'],
        ['Bookings Included in Basis', bookings.basis_included ?? 0],
        ['Total Bookings Created', bookings.total ?? 0],
        ['Completed Bookings', bookings.completed ?? 0],
        ['Confirmed Bookings', bookings.confirmed ?? 0],
        ['Pending Bookings', bookings.pending ?? 0],
        ['Cancelled Bookings', bookings.cancelled ?? 0],
        ['Vehicles Released', ops.rentals_released ?? 0],
        ['Vehicles Returned', ops.rentals_returned ?? 0],
        ['Currently Overdue Rentals', ops.overdue_active ?? 0],
        ['Maintenance Logs Started', ops.maintenance_logs ?? 0],
        [],
        ['FINANCIAL SUMMARY', 'Amount (PHP)'],
        ['Deposits Collected', Number(finance.by_type?.deposit || 0).toFixed(2)],
        ['Rental Payments Collected', Number(finance.by_type?.rental || 0).toFixed(2)],
        ['Late Penalties Collected', Number(finance.by_type?.penalty || 0).toFixed(2)],
        ['Gross Collections', Number(finance.gross_collected || 0).toFixed(2)],
        ['Refunds Issued', Number(finance.refunds || 0).toFixed(2)],
        ['Net Cash Collected', Number(finance.net_cash_collected || 0).toFixed(2)],
        ['Maintenance Expenses', Number(finance.maintenance_cost || 0).toFixed(2)],
        ['Net Operating Income', Number(finance.net_operating_income || 0).toFixed(2)],
        ['Cash Payments', Number(finance.by_method?.cash || 0).toFixed(2)],
        ['GCash Payments', Number(finance.by_method?.gcash || 0).toFixed(2)],
        ['Card Payments', Number(finance.by_method?.card || 0).toFixed(2)],
        [],
        ['VEHICLE PERFORMANCE'],
        ['Rank', 'Vehicle', 'Plate Number', 'Category', 'Daily Rate (PHP)', 'Rentals', 'Total Revenue (PHP)'],
        ...(summary.top_vehicles || []).map((v, idx) => [
            idx + 1,
            v.vehicle,
            v.plate_number,
            v.category,
            Number(v.daily_rate || 0).toFixed(2),
            v.rental_count ?? 0,
            Number(v.total_revenue || 0).toFixed(2),
        ]),
        [],
        ['PAYMENT TRANSACTIONS'],
        ['Receipt #', 'Booking Ref', 'Customer', 'Vehicle', 'Type', 'Method', 'Paid At', 'Amount (PHP)'],
        ...(summary.transactions || []).map((p) => [
            p.receipt_number || '—',
            p.booking?.reference_code || '—',
            p.booking?.customer?.name || '—',
            p.booking?.vehicle ? `${p.booking.vehicle.brand} ${p.booking.vehicle.model}` : '—',
            (p.type || '').toUpperCase(),
            (p.method || '').toUpperCase(),
            formatReadableDate(p.paid_at),
            Number(p.amount || 0).toFixed(2),
        ])
    );

    const csvString = '\uFEFF' + rows.map((line) => line.map(csvCell).join(',')).join('\r\n');
    const filename = buildFilename(summary, 'csv');
    triggerDownload(new Blob([csvString], { type: 'text/csv;charset=utf-8;' }), filename);
    return filename;
}

export async function exportSummaryReportToPdf(summary, options = {}) {
    const [{ jsPDF }, autoTableModule] = await Promise.all([
        import('jspdf'),
        import('jspdf-autotable'),
    ]);
    const autoTable = autoTableModule.default || autoTableModule;

    const doc = new jsPDF({ orientation: 'portrait', unit: 'pt', format: 'a4' });
    const meta = summary.meta || {};
    const bookings = summary.bookings_summary || {};
    const ops = summary.operations_summary || {};
    const finance = summary.financial_summary || {};
    const title = (options.title || '').trim() || `Car Rental Summary Report — ${meta.period_label || 'Selected Period'}`;

    const pageWidth = doc.internal.pageSize.getWidth();

    // Executive Navy Header Banner
    doc.setFillColor(16, 29, 50);
    doc.rect(0, 0, pageWidth, 88, 'F');
    doc.setFillColor(198, 161, 91);
    doc.rect(0, 88, pageWidth, 4, 'F');

    doc.setTextColor(198, 161, 91);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.text('CAR RENTAL — EXECUTIVE ANALYTICS REPORT', 40, 30);

    doc.setTextColor(255, 255, 255);
    doc.setFontSize(16);
    doc.text(title, 40, 52);

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9);
    doc.setTextColor(220, 224, 232);
    doc.text(
        `Period: ${meta.period_label || 'All Time'}   |   Basis: ${meta.basis_label || 'Completed Rentals Only'}   |   Prepared by: ${meta.prepared_by || 'System Admin'}`,
        40,
        72
    );

    let y = 112;
    if (options.notes?.trim()) {
        doc.setTextColor(60, 60, 60);
        doc.setFont('helvetica', 'italic');
        doc.setFontSize(9.5);
        doc.text(`Notes: ${options.notes.trim()}`, 40, y, { maxWidth: pageWidth - 80 });
        y += 22;
    }

    // Section 1: Financial & Operational KPIs
    doc.setTextColor(16, 29, 50);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.text('1. Executive Summary', 40, y);

    autoTable(doc, {
        startY: y + 8,
        margin: { left: 40, right: 40 },
        head: [['Metric', 'Value', 'Financial Metric', 'Amount']],
        body: [
            ['Bookings in Basis', String(bookings.basis_included ?? 0), 'Gross Collections', `PHP ${formatMoney(finance.gross_collected)}`],
            ['Total Bookings Created', String(bookings.total ?? 0), 'Deposits', `PHP ${formatMoney(finance.by_type?.deposit)}`],
            ['Completed / Confirmed', `${bookings.completed ?? 0} / ${bookings.confirmed ?? 0}`, 'Rental Payments', `PHP ${formatMoney(finance.by_type?.rental)}`],
            ['Pending / Cancelled', `${bookings.pending ?? 0} / ${bookings.cancelled ?? 0}`, 'Late Penalties', `PHP ${formatMoney(finance.by_type?.penalty)}`],
            ['Released / Returned', `${ops.rentals_released ?? 0} / ${ops.rentals_returned ?? 0}`, 'Refunds Issued', `PHP ${formatMoney(finance.refunds)}`],
            ['Overdue Active Rentals', String(ops.overdue_active ?? 0), 'Maintenance Expenses', `PHP ${formatMoney(finance.maintenance_cost)}`],
            ['Maintenance Logs', String(ops.maintenance_logs ?? 0), 'Net Operating Income', `PHP ${formatMoney(finance.net_operating_income)}`],
        ],
        headStyles: { fillColor: [16, 29, 50], textColor: [198, 161, 91], fontStyle: 'bold', fontSize: 9 },
        styles: { fontSize: 8.5, cellPadding: 5, textColor: [37, 37, 37] },
        columnStyles: { 1: { halign: 'right', fontStyle: 'bold' }, 3: { halign: 'right', fontStyle: 'bold' } },
        alternateRowStyles: { fillColor: [250, 249, 246] },
    });

    // Section 2: Vehicle Performance
    let nextY = doc.lastAutoTable.finalY + 22;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.setTextColor(16, 29, 50);
    doc.text('2. Top Vehicle Performance', 40, nextY);

    autoTable(doc, {
        startY: nextY + 8,
        margin: { left: 40, right: 40 },
        head: [['#', 'Vehicle', 'Plate', 'Category', 'Daily Rate', 'Rentals', 'Revenue']],
        body: (summary.top_vehicles || []).map((v, idx) => [
            String(idx + 1),
            v.vehicle,
            v.plate_number,
            v.category,
            `PHP ${formatMoney(v.daily_rate)}`,
            String(v.rental_count ?? 0),
            `PHP ${formatMoney(v.total_revenue)}`,
        ]),
        headStyles: { fillColor: [16, 29, 50], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 8.5 },
        styles: { fontSize: 8.5, cellPadding: 5 },
        columnStyles: {
            4: { halign: 'right' },
            5: { halign: 'center', fontStyle: 'bold' },
            6: { halign: 'right', fontStyle: 'bold' },
        },
        alternateRowStyles: { fillColor: [250, 249, 246] },
    });

    // Section 3: Transactions
    nextY = doc.lastAutoTable.finalY + 22;
    if (nextY > doc.internal.pageSize.getHeight() - 120) {
        doc.addPage();
        nextY = 48;
    }

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(11);
    doc.setTextColor(16, 29, 50);
    doc.text(`3. Payment Transactions (${(summary.transactions || []).length})`, 40, nextY);

    autoTable(doc, {
        startY: nextY + 8,
        margin: { left: 40, right: 40 },
        head: [['Receipt #', 'Booking Ref', 'Customer', 'Type', 'Method', 'Paid At', 'Amount']],
        body: (summary.transactions || []).length
            ? summary.transactions.map((p) => [
                p.receipt_number || '—',
                p.booking?.reference_code || '—',
                p.booking?.customer?.name || '—',
                (p.type || '').toUpperCase(),
                (p.method || '').toUpperCase(),
                formatReadableDate(p.paid_at),
                `PHP ${formatMoney(p.amount)}`,
            ])
            : [['—', 'No transactions recorded for this period', '', '', '', '', 'PHP 0.00']],
        headStyles: { fillColor: [16, 29, 50], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 8 },
        styles: { fontSize: 8, cellPadding: 4.5 },
        columnStyles: { 6: { halign: 'right', fontStyle: 'bold' } },
        alternateRowStyles: { fillColor: [250, 249, 246] },
    });

    // Footer with page numbers
    const pageCount = doc.internal.getNumberOfPages();
    const pageHeight = doc.internal.pageSize.getHeight();
    for (let i = 1; i <= pageCount; i++) {
        doc.setPage(i);
        doc.setFontSize(8);
        doc.setTextColor(120, 120, 120);
        doc.text(`Generated on ${formatReadableDate(meta.generated_at)}`, 40, pageHeight - 24);
        doc.text(`Page ${i} of ${pageCount}`, pageWidth - 40, pageHeight - 24, { align: 'right' });
    }

    const filename = buildFilename(summary, 'pdf');
    doc.save(filename);
    return filename;
}

export async function exportSummaryReportToDocx(summary, options = {}) {
    const docx = await import('docx');
    const {
        AlignmentType,
        BorderStyle,
        Document,
        HeadingLevel,
        Packer,
        Paragraph,
        ShadingType,
        Table,
        TableCell,
        TableRow,
        TextRun,
        WidthType,
    } = docx;

    const meta = summary.meta || {};
    const bookings = summary.bookings_summary || {};
    const ops = summary.operations_summary || {};
    const finance = summary.financial_summary || {};
    const title = (options.title || '').trim() || `Car Rental Summary Report — ${meta.period_label || 'Selected Period'}`;

    const makeHeaderRow = (labels) =>
        new TableRow({
            tableHeader: true,
            children: labels.map(
                (label) =>
                    new TableCell({
                        shading: { type: ShadingType.SOLID, color: '101D32' },
                        margins: { top: 80, bottom: 80, left: 100, right: 100 },
                        children: [
                            new Paragraph({
                                children: [new TextRun({ text: label, bold: true, color: 'FFFFFF', size: 19 })],
                            }),
                        ],
                    })
            ),
        });

    const makeDataRow = (cells, rightAlignCols = []) =>
        new TableRow({
            children: cells.map(
                (val, idx) =>
                    new TableCell({
                        margins: { top: 65, bottom: 65, left: 100, right: 100 },
                        borders: {
                            bottom: { style: BorderStyle.SINGLE, size: 1, color: 'E6E4DD' },
                        },
                        children: [
                            new Paragraph({
                                alignment: rightAlignCols.includes(idx) ? AlignmentType.RIGHT : AlignmentType.LEFT,
                                children: [new TextRun({ text: String(val ?? '—'), size: 19, color: '252525' })],
                            }),
                        ],
                    })
            ),
        });

    const sectionHeading = (text) =>
        new Paragraph({
            heading: HeadingLevel.HEADING_2,
            spacing: { before: 280, after: 120 },
            children: [new TextRun({ text, bold: true, color: '101D32', size: 24 })],
        });

    const children = [
        new Paragraph({
            spacing: { after: 60 },
            children: [new TextRun({ text: 'CAR RENTAL — EXECUTIVE REPORT', bold: true, color: 'C6A15B', size: 18 })],
        }),
        new Paragraph({
            heading: HeadingLevel.HEADING_1,
            spacing: { after: 120 },
            children: [new TextRun({ text: title, bold: true, color: '101D32', size: 32 })],
        }),
        new Paragraph({
            spacing: { after: 60 },
            children: [
                new TextRun({ text: 'Reporting Period: ', bold: true, size: 20 }),
                new TextRun({ text: `${meta.period_label || 'All Time'}   |   `, size: 20 }),
                new TextRun({ text: 'Basis: ', bold: true, size: 20 }),
                new TextRun({ text: meta.basis_label || 'Completed Rentals Only', size: 20 }),
            ],
        }),
        new Paragraph({
            spacing: { after: 120 },
            children: [
                new TextRun({ text: 'Prepared By: ', bold: true, size: 20 }),
                new TextRun({ text: `${meta.prepared_by || 'System Admin'}   |   `, size: 20 }),
                new TextRun({ text: 'Generated On: ', bold: true, size: 20 }),
                new TextRun({ text: formatReadableDate(meta.generated_at), size: 20 }),
            ],
        }),
    ];

    if (options.notes?.trim()) {
        children.push(
            new Paragraph({
                spacing: { after: 160 },
                children: [
                    new TextRun({ text: 'Admin Remarks: ', bold: true, size: 20, color: '101D32' }),
                    new TextRun({ text: options.notes.trim(), italics: true, size: 20, color: '555555' }),
                ],
            })
        );
    }

    children.push(
        sectionHeading('1. Bookings & Financial Summary'),
        new Table({
            width: { size: 100, type: WidthType.PERCENTAGE },
            rows: [
                makeHeaderRow(['Operational Metric', 'Value', 'Financial Metric', 'Amount (PHP)']),
                makeDataRow(['Bookings Included in Basis', bookings.basis_included ?? 0, 'Gross Collections', `PHP ${formatMoney(finance.gross_collected)}`], [1, 3]),
                makeDataRow(['Total Bookings Created', bookings.total ?? 0, 'Deposits', `PHP ${formatMoney(finance.by_type?.deposit)}`], [1, 3]),
                makeDataRow(['Completed / Confirmed', `${bookings.completed ?? 0} / ${bookings.confirmed ?? 0}`, 'Rental Payments', `PHP ${formatMoney(finance.by_type?.rental)}`], [1, 3]),
                makeDataRow(['Pending / Cancelled', `${bookings.pending ?? 0} / ${bookings.cancelled ?? 0}`, 'Late Penalties', `PHP ${formatMoney(finance.by_type?.penalty)}`], [1, 3]),
                makeDataRow(['Released / Returned', `${ops.rentals_released ?? 0} / ${ops.rentals_returned ?? 0}`, 'Refunds Issued', `PHP ${formatMoney(finance.refunds)}`], [1, 3]),
                makeDataRow(['Overdue Rentals', ops.overdue_active ?? 0, 'Maintenance Cost', `PHP ${formatMoney(finance.maintenance_cost)}`], [1, 3]),
                makeDataRow(['Maintenance Logs', ops.maintenance_logs ?? 0, 'Net Operating Income', `PHP ${formatMoney(finance.net_operating_income)}`], [1, 3]),
            ],
        }),

        sectionHeading('2. Top Vehicle Performance'),
        new Table({
            width: { size: 100, type: WidthType.PERCENTAGE },
            rows: [
                makeHeaderRow(['#', 'Vehicle', 'Plate', 'Category', 'Rentals', 'Total Revenue']),
                ...(summary.top_vehicles || []).map((v, idx) =>
                    makeDataRow(
                        [idx + 1, v.vehicle, v.plate_number, v.category, v.rental_count ?? 0, `PHP ${formatMoney(v.total_revenue)}`],
                        [4, 5]
                    )
                ),
            ],
        }),

        sectionHeading(`3. Payment Transactions (${(summary.transactions || []).length})`),
        new Table({
            width: { size: 100, type: WidthType.PERCENTAGE },
            rows: [
                makeHeaderRow(['Receipt #', 'Booking Ref', 'Customer', 'Type', 'Method', 'Paid At', 'Amount']),
                ...((summary.transactions || []).length
                    ? summary.transactions.map((p) =>
                        makeDataRow(
                            [
                                p.receipt_number || '—',
                                p.booking?.reference_code || '—',
                                p.booking?.customer?.name || '—',
                                (p.type || '').toUpperCase(),
                                (p.method || '').toUpperCase(),
                                formatReadableDate(p.paid_at),
                                `PHP ${formatMoney(p.amount)}`,
                            ],
                            [6]
                        )
                    )
                    : [makeDataRow(['—', 'No transactions recorded for this period', '', '', '', '', 'PHP 0.00'], [6])]),
            ],
        })
    );

    const doc = new Document({
        sections: [{ children }],
    });

    const blob = await Packer.toBlob(doc);
    const filename = buildFilename(summary, 'docx');
    triggerDownload(blob, filename);
    return filename;
}

export async function exportSummaryReport(format, summary, options = {}) {
    switch (format) {
        case 'pdf':
            return exportSummaryReportToPdf(summary, options);
        case 'docx':
            return exportSummaryReportToDocx(summary, options);
        case 'csv':
            return exportSummaryReportToCsv(summary, options);
        case 'xlsx':
        default:
            return exportSummaryReportToExcel(summary, options);
    }
}
