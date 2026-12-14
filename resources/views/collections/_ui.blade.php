{{-- Shared look for the collection approval screens --}}
<style>
    .cx-head h4 { letter-spacing:-.01em; }
    .cx-stat { background:#fff; border:1px solid #e9edf3; border-radius:14px; padding:16px 18px; display:flex; align-items:center; gap:14px; box-shadow:0 1px 2px rgba(16,24,40,.04); }
    .cx-stat .ic { width:42px; height:42px; border-radius:12px; display:grid; place-items:center; font-size:1.15rem; flex:none; }
    .cx-stat .lbl { font-size:.74rem; text-transform:uppercase; letter-spacing:.06em; color:#6b7686; margin:0; }
    .cx-stat .val { font-size:1.35rem; font-weight:700; margin:0; line-height:1.2; }
    .cx-filter { border:1px solid #e9edf3; border-radius:14px; box-shadow:0 1px 2px rgba(16,24,40,.04); }
    .cx-filter .form-label { font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:#6b7686; font-weight:600; margin-bottom:4px; }
    .cx-filter .form-control, .cx-filter .form-select { font-size:.86rem; border-color:#dde3ec; border-radius:9px; }
    .cx-filter .form-control:focus, .cx-filter .form-select:focus { box-shadow:0 0 0 3px rgba(13,110,253,.12); }
    .cx-table-card { border:1px solid #e9edf3; border-radius:14px; overflow:hidden; box-shadow:0 1px 2px rgba(16,24,40,.04); }
    .cx-table thead th { position:sticky; top:0; z-index:2; background:#f5f7fb; color:#475467; font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; font-weight:600; border-bottom:1px solid #e3e8f0; padding:.7rem .75rem; }
    .cx-table tbody td { padding:.6rem .75rem; border-color:#f0f2f6; }
    .cx-table tbody tr:hover { background:#f8faff; }
    .cx-scroll { max-height:68vh; overflow:auto; }
    .cx-pill { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; font-size:.74rem; font-weight:600; }
    .cx-pill.ok { background:#e7f6ec; color:#157347; } .cx-pill.wait { background:#fff4db; color:#946200; } .cx-pill.no { background:#fde8e8; color:#b42318; }
    .cx-who { display:inline-flex; align-items:center; gap:6px; font-weight:500; }
    .cx-who .av { width:22px; height:22px; border-radius:50%; background:#e8f0fe; color:#1a56db; display:grid; place-items:center; font-size:.62rem; font-weight:700; }
    .cx-bar { background:#f5f7fb; border-bottom:1px solid #e3e8f0; }
    .cx-bkt { display:inline-block; min-width:26px; text-align:center; padding:1px 7px; border-radius:6px; background:#eef2ff; color:#3730a3; font-weight:700; font-size:.76rem; }
    .cx-n { display:inline-block; min-width:20px; padding:0 6px; margin-left:4px; border-radius:999px; background:rgba(255,255,255,.28); font-size:.72rem; font-weight:700; line-height:1.5; text-align:center; }
    .btn-outline-danger .cx-n { background:#fde8e8; color:#b42318; }
    .cx-bar .btn:disabled { opacity:.45; }
</style>
