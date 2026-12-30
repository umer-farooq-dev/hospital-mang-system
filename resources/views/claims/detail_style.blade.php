{{-- Styles of the detailed insurer invoice (claims and single insured bills). --}}
    <style>
        @page { size: A4; margin: 12mm 12mm 18mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; }
        .clinic b { font-size: 15px; } .muted { color: #555; }
        .title { background: #ddd; font-size: 20px; font-weight: bold; text-align: center; padding: 6px; margin: 10px 0; letter-spacing: 1px; }
        .boxes { display: flex; gap: 12px; margin-bottom: 10px; } .box { flex: 1; border: 1px solid #555; border-radius: 6px; padding: 8px; }
        .box .k { display: inline-block; min-width: 135px; font-weight: bold; } .box .k2 { display: inline-block; min-width: 110px; } .doit { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #777; padding: 3px 5px; }
        th { background: #ddd; text-align: left; font-size: 10px; } .num { text-align: right; white-space: nowrap; }
        tr.cat td { background: #eee; font-weight: bold; } tr.sub td { background: #f6f6f6; font-weight: bold; }
        .totals { margin-top: 10px; display: flex; gap: 12px; } .totals .box table td { border: 0; padding: 2px 4px; } .totals .box table.cond { margin-top: 4px; } .totals .box table.cond th, .totals .box table.cond td { border: 1px solid #777; padding: 2px 4px; }
        .words { margin: 12px 0; } .sign { display: flex; justify-content: space-between; margin-top: 18px; }
        .footer { position: fixed; bottom: -12mm; left: 0; right: 0; text-align: center; font-weight: bold; font-size: 13px; }
        .page { page-break-after: always; } .page:last-of-type { page-break-after: auto; }
        @media print { .no-print { display: none; } }
    </style>
