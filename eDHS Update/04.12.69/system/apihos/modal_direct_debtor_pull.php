<!-- ====================================================================================
     🏥 eDebtor Hospital System (eDHS) - Direct HOSxP Debtor Pull Modal UI
     ====================================================================================
     หน้าต่าง Modal สำหรับดึงข้อมูลลูกหนี้ตรงจากฐานข้อมูล HOSxP ($conn2)
     รองรับ Live Preview (0.2s), เลือกสิทธิ, Batch Chunk Ingestion, Progress Bar, และ Safe Rollback
     ==================================================================================== -->

<?php
$hos_dp_prefix = file_exists(__DIR__ . '/../../assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.min.js') ? '../assets' : 'assets';

// โหลดรายชื่อผังบัญชีลูกหนี้สำหรับ Dropdown เลือกลบข้อมูลใน Tab 2
$hos_del_accounts = ['opd' => [], 'ipd' => []];
if (isset($conn) && $conn) {
    $res_codes = mysqli_query($conn, "SELECT Code, Name FROM tb_code WHERE (Code LIKE '1102050101%' OR Code LIKE '1102050102%' OR Name LIKE '%ลูกหนี้%') AND Name NOT LIKE '%ค่าเผื่อ%' AND Code NOT LIKE '110205012%' AND Code NOT LIKE '5108%' ORDER BY Code ASC");
    if ($res_codes) {
        while ($r_c = mysqli_fetch_assoc($res_codes)) {
            $c_code = trim($r_c['Code']);
            $c_name = trim($r_c['Name']);
            if (strpos($c_code, '110205012') === 0 || strpos($c_code, '5108') === 0 || strpos($c_name, 'ค่าเผื่อ') !== false || strpos($c_name, 'หนี้สูญ') !== false) {
                continue;
            }
            $c_item = ['code' => $c_code, 'name' => $c_name];
            $c_has_ip = preg_match('/(\bIP\b|ผู้ป่วยใน|ชำระเงินIP|ชำระเงิน IP)/ui', $c_name);
            $c_has_op = preg_match('/(\bOP\b|ผู้ป่วยนอก|P&P|ชำระเงินOP|ชำระเงิน OP)/ui', $c_name);
            if (in_array($c_code, ['1102050101.201', '1102050101.203', '1102050101.204', '1102050101.209', '1102050101.216', '1102050101.301', '1102050101.303', '1102050101.309', '1102050101.401', '1102050101.501', '1102050101.503', '1102050101.505', '1102050101.701', '1102050101.702', '1102050101.703', '1102050102.106', '1102050102.108', '1102050102.110', '1102050102.201', '1102050102.301', '1102050102.602', '1102050102.801', '1102050102.803'])) {
                $c_has_op = true; $c_has_ip = false;
            }
            if (in_array($c_code, ['1102050101.202', '1102050101.205', '1102050101.206', '1102050101.217', '1102050101.302', '1102050101.304', '1102050101.308', '1102050101.310', '1102050101.402', '1102050101.502', '1102050101.504', '1102050101.506', '1102050101.704', '1102050102.107', '1102050102.109', '1102050102.111', '1102050102.302', '1102050102.603', '1102050102.802', '1102050102.804'])) {
                $c_has_ip = true; $c_has_op = false;
            }
            if (strpos($c_code, '.307') !== false || (!$c_has_op && !$c_has_ip)) {
                $c_has_op = true; $c_has_ip = true;
            }
            if ($c_has_op) $hos_del_accounts['opd'][] = $c_item;
            if ($c_has_ip) $hos_del_accounts['ipd'][] = $c_item;
        }
    }
}
?>
<link rel="stylesheet" href="<?= $hos_dp_prefix ?>/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.min.css">

<style>
/* บังคับให้ Modal แสดงผลเต็มจอ (Fullscreen Modal) */
#modalDirectDebtorPull {
  z-index: 10050 !important;
}
#modalDirectDebtorPull .modal-dialog.modal-fullscreen {
  width: 100vw !important;
  max-width: 100vw !important;
  height: 100vh !important;
  margin: 0 !important;
  padding: 0 !important;
}
#modalDirectDebtorPull .modal-content {
  height: 100vh !important;
  border: none !important;
  border-radius: 0 !important;
  display: flex !important;
  flex-direction: column !important;
}
#modalDirectDebtorPull .modal-header {
  padding: 0.85rem 1.75rem !important;
  background: #ffffff;
  border-bottom: 1px solid #e2e8f0;
  box-shadow: 0 2px 6px -1px rgba(0, 0, 0, 0.04);
  flex-shrink: 0 !important;
  border-radius: 0 !important;
}
#modalDirectDebtorPull .modal-body {
  flex: 1 1 auto !important;
  overflow-y: auto !important;
  padding: 1rem 1.5rem !important;
}
#modalDirectDebtorPull .modal-footer {
  flex-shrink: 0 !important;
  border-radius: 0 !important;
  padding: 0.75rem 1.5rem !important;
  pointer-events: auto !important;
  position: relative !important;
  z-index: 1055 !important;
}
#modalDirectDebtorPull .modal-footer button {
  pointer-events: auto !important;
  cursor: pointer !important;
}
.swal2-container, body .swal2-container {
  z-index: 999999 !important;
  pointer-events: auto !important;
}
.swal2-popup {
  z-index: 1000000 !important;
}
/* Z-Index และความสวยงามของ Thai Bootstrap Datepicker */
.datepicker.datepicker-dropdown {
  z-index: 10060 !important;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  padding: 8px;
}
.datepicker table tr td.active, 
.datepicker table tr td.active:hover, 
.datepicker table tr td.active.disabled, 
.datepicker table tr td.active.disabled:hover {
  background-color: #2563eb !important;
  background-image: none !important;
  border-radius: 6px;
}
.datepicker table tr td.today, 
.datepicker table tr td.today:hover {
  background-color: #eff6ff !important;
  color: #2563eb !important;
  border-radius: 6px;
}
.datepicker table tr td.day:hover {
  background-color: #f1f5f9;
  border-radius: 6px;
}
.hos-custom-acc-select {
  font-size: 12px;
  max-width: 320px;
  padding: 0.25rem 0.5rem;
  border-radius: 6px;
}
.hos-row-unmapped {
  background-color: #fffbeb !important;
}
.badge-custom-mapped {
  font-size: 10.5px;
  background: #f0fdf4;
  color: #166534;
  border: 1px solid #bbf7d0;
  padding: 2px 6px;
  border-radius: 4px;
}
#modalDirectDebtorPull .hos-modal-icon {
  width: 46px;
  height: 46px;
  border-radius: 12px;
  background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
  color: #1d4ed8;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.18);
  flex-shrink: 0;
}

/* ====================================================================
   Modern Segmented Tab Switcher (ตำแหน่งวางใหม่บน Header สวยงามมาตรฐาน)
   ==================================================================== */
.hos-header-tab-wrapper {
  background: #f1f5f9;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  padding: 3px;
  box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.04);
}
.hos-header-tab-pills {
  list-style: none;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.hos-header-tab-pills .nav-link {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  padding: 0.45rem 1rem;
  border-radius: 8px;
  border: 1px solid transparent;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  display: inline-flex;
  align-items: center;
  background: transparent;
  line-height: 1.25;
  white-space: nowrap;
}
.hos-header-tab-pills .nav-link:hover {
  color: #0f172a;
  background: rgba(255, 255, 255, 0.75);
}
/* ปุ่มนำเข้าข้อมูลลูกหนี้ - Active State */
.hos-header-tab-pills #hos-pull-tab.active {
  background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
  color: #ffffff !important;
  font-weight: 700;
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.28);
  border-color: #1d4ed8;
}
.hos-header-tab-pills #hos-pull-tab.active i {
  color: #ffffff !important;
}
/* ปุ่มลบข้อมูลลูกหนี้ปลอดภัย - Default & Active States */
.hos-header-tab-pills #hos-delete-tab {
  color: #dc2626;
}
.hos-header-tab-pills #hos-delete-tab:hover {
  color: #b91c1c;
  background: #fee2e2;
}
.hos-header-tab-pills #hos-delete-tab.active {
  background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
  color: #ffffff !important;
  font-weight: 700;
  box-shadow: 0 2px 8px rgba(220, 38, 38, 0.28);
  border-color: #b91c1c;
}
.hos-header-tab-pills #hos-delete-tab.active i {
  color: #ffffff !important;
}
#modalDirectDebtorPull .hos-control-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 1.25rem 1.5rem;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
}
#modalDirectDebtorPull .hos-metric-card {
  background: #ffffff;
  border-radius: 10px;
  padding: 0.65rem 1rem;
  border: 1px solid #e2e8f0;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
  transition: all 0.2s ease;
  position: relative;
  overflow: hidden;
}
#modalDirectDebtorPull .hos-metric-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 14px rgba(15, 23, 42, 0.07);
}
#modalDirectDebtorPull .hos-card-opd {
  border-left: 4px solid #2563eb !important;
}
#modalDirectDebtorPull .hos-card-ipd {
  border-left: 4px solid #16a34a !important;
}
#modalDirectDebtorPull .hos-card-total {
  border-left: 4px solid #4f46e5 !important;
}
#modalDirectDebtorPull .hos-metric-icon {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  flex-shrink: 0;
}
#modalDirectDebtorPull .hos-card-opd .hos-metric-icon {
  background: #eff6ff;
  color: #2563eb;
}
#modalDirectDebtorPull .hos-card-ipd .hos-metric-icon {
  background: #f0fdf4;
  color: #16a34a;
}
#modalDirectDebtorPull .hos-card-total .hos-metric-icon {
  background: #eef2ff;
  color: #4f46e5;
}
#modalDirectDebtorPull .hos-metric-title {
  font-size: 12.5px;
  font-weight: 700;
  color: #0f172a;
}
#modalDirectDebtorPull .hos-badge-cases {
  font-weight: 700;
  font-size: 11px;
  padding: 2px 7px;
  border-radius: 12px;
}
#modalDirectDebtorPull .hos-card-opd .hos-badge-cases {
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
}
#modalDirectDebtorPull .hos-card-ipd .hos-badge-cases {
  background: #f0fdf4;
  color: #15803d;
  border: 1px solid #bbf7d0;
}
#modalDirectDebtorPull .hos-card-total .hos-badge-cases {
  background: #eef2ff;
  color: #4338ca;
  border: 1px solid #c7d2fe;
}
#modalDirectDebtorPull .hos-metric-val {
  font-size: 17px;
  font-weight: 700;
  letter-spacing: -0.2px;
  line-height: 1.25;
}
#modalDirectDebtorPull .hos-card-opd .hos-metric-val {
  color: #1d4ed8;
}
#modalDirectDebtorPull .hos-card-ipd .hos-metric-val {
  color: #15803d;
}
#modalDirectDebtorPull .hos-card-total .hos-metric-val {
  color: #312e81;
  font-size: 18px;
}
#modalDirectDebtorPull .hos-metric-sub {
  font-size: 11px;
  color: #475569;
  font-weight: 500;
}
#modalDirectDebtorPull .hos-badge-exec {
  background: #f8fafc;
  color: #475569;
  border: 1px solid #e2e8f0;
  font-size: 10px;
  font-weight: 600;
  padding: 1px 6px;
  border-radius: 4px;
}

/* Distinct Table Header & Modern Table Wrapper (Responsive Height in Fullscreen) */
#modalDirectDebtorPull .hos-preview-table-wrapper {
  max-height: calc(100vh - 410px);
  min-height: 400px;
  overflow-y: auto;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  background: #ffffff;
}
#modalDirectDebtorPull #tblHosRights {
  font-size: 13px;
  margin-bottom: 0;
  border-collapse: separate;
  border-spacing: 0;
}
#modalDirectDebtorPull #tblHosRights thead {
  position: sticky;
  top: 0;
  z-index: 15;
}
#modalDirectDebtorPull #tblHosRights thead th {
  background: #475569 !important;
  color: #ffffff !important;
  font-weight: 700 !important;
  font-size: 13px !important;
  text-align: center;
  vertical-align: middle;
  padding: 0.8rem 0.65rem !important;
  border: none !important;
  border-bottom: 2px solid #334155 !important;
  border-right: 1px solid rgba(255, 255, 255, 0.15) !important;
  white-space: nowrap;
  letter-spacing: 0.2px;
}
#modalDirectDebtorPull #tblHosRights thead th:last-child {
  border-right: none !important;
}
#modalDirectDebtorPull #tblHosRights thead th .text-light-muted {
  color: #cbd5e1;
  font-weight: 500;
  font-size: 11.5px;
}
#modalDirectDebtorPull #tblHosRights tbody td {
  padding: 0.65rem 0.65rem;
  vertical-align: middle;
  border-bottom: 1px solid #f1f5f9;
}
#modalDirectDebtorPull #tblHosRights tbody tr {
  transition: background-color 0.15s ease;
}
#modalDirectDebtorPull #tblHosRights tbody tr:hover {
  background-color: #f8fafc !important;
}

/* ====================================================================
   Dark Grey Checkbox Theme (กลมกลืนกับหัวตารางสีเทาเข้ม)
   ==================================================================== */
#modalDirectDebtorPull .form-check-input[type="checkbox"],
#modalDirectDebtorPull #tblHosRights .form-check-input {
  cursor: pointer;
  width: 18px !important;
  height: 18px !important;
  border: 1.5px solid #64748b !important;
  border-radius: 4px !important;
  transition: all 0.15s ease-in-out;
  accent-color: #475569 !important;
}
#modalDirectDebtorPull .form-check-input[type="checkbox"]:hover,
#modalDirectDebtorPull #tblHosRights .form-check-input:hover {
  border-color: #334155 !important;
}
#modalDirectDebtorPull .form-check-input[type="checkbox"]:focus,
#modalDirectDebtorPull #tblHosRights .form-check-input:focus {
  border-color: #475569 !important;
  outline: 0 !important;
  box-shadow: 0 0 0 0.2rem rgba(71, 85, 105, 0.25) !important;
}
#modalDirectDebtorPull .form-check-input[type="checkbox"]:checked,
#modalDirectDebtorPull .form-check-input[type="checkbox"]:indeterminate,
#modalDirectDebtorPull #tblHosRights .form-check-input:checked,
#modalDirectDebtorPull #tblHosRights tbody .hos-right-chk:checked {
  background-color: #475569 !important;
  border-color: #334155 !important;
  box-shadow: 0 1px 4px rgba(51, 65, 85, 0.3) !important;
}
/* Checkbox บนหัวตาราง (Master Checkbox on Dark Slate Grey Header) */
#modalDirectDebtorPull #tblHosRights thead .form-check-input,
#modalDirectDebtorPull #chk_select_all_header {
  border: 1.5px solid #cbd5e1 !important;
  background-color: transparent !important;
}
#modalDirectDebtorPull #tblHosRights thead .form-check-input:hover,
#modalDirectDebtorPull #chk_select_all_header:hover {
  border-color: #ffffff !important;
}
#modalDirectDebtorPull #tblHosRights thead .form-check-input:checked,
#modalDirectDebtorPull #chk_select_all_header:checked {
  background-color: #1e293b !important;
  border-color: #ffffff !important;
  box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.25), 0 1px 4px rgba(15, 23, 42, 0.5) !important;
}
#modalDirectDebtorPull #tblHosRights thead .form-check-input:focus,
#modalDirectDebtorPull #chk_select_all_header:focus {
  border-color: #ffffff !important;
  box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.3) !important;
}
/* สถานะ Disabled สำหรับสิทธิที่ถูกล็อก */
#modalDirectDebtorPull #tblHosRights .form-check-input:disabled,
#modalDirectDebtorPull #tblHosRights tbody .hos-right-chk:disabled {
  background-color: #e2e8f0 !important;
  border-color: #cbd5e1 !important;
  opacity: 0.6 !important;
  cursor: not-allowed !important;
  box-shadow: none !important;
}

/* Sortable Table Columns */
#modalDirectDebtorPull #tblHosRights thead th.sortable {
  cursor: pointer;
  user-select: none;
  transition: background-color 0.15s ease;
}
#modalDirectDebtorPull #tblHosRights thead th.sortable:hover {
  background-color: #334155 !important;
}
#modalDirectDebtorPull #tblHosRights thead th .sort-icon {
  font-size: 13px;
  margin-left: 4px;
  vertical-align: middle;
  opacity: 0.6;
  transition: opacity 0.15s ease, color 0.15s ease;
}
#modalDirectDebtorPull #tblHosRights thead th.sorted-asc .sort-icon,
#modalDirectDebtorPull #tblHosRights thead th.sorted-desc .sort-icon {
  opacity: 1;
  color: #fef08a !important;
}

/* OPD / IPD Type Filter Pills */
#modalDirectDebtorPull .hos-type-filter-pills .nav-link {
  font-size: 13px;
  font-weight: 600;
  padding: 0.38rem 0.85rem;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #475569;
  transition: all 0.2s ease;
}
#modalDirectDebtorPull .hos-type-filter-pills .nav-link:hover {
  background: #f1f5f9;
  color: #0f172a;
}
#modalDirectDebtorPull .hos-type-filter-pills .nav-link.active {
  background: #475569;
  color: #ffffff !important;
  border-color: #475569;
  box-shadow: 0 2px 6px rgba(71, 85, 105, 0.2);
}
#modalDirectDebtorPull .hos-type-filter-pills .nav-link.active.tab-opd {
  background: #2563eb;
  border-color: #2563eb;
  color: #ffffff !important;
}
#modalDirectDebtorPull .hos-type-filter-pills .nav-link.active.tab-unmapped {
  background: #d97706;
  border-color: #d97706;
  color: #ffffff !important;
  box-shadow: 0 2px 6px rgba(217, 119, 6, 0.25);
}
#modalDirectDebtorPull .hos-type-filter-pills .nav-link.active .badge {
  background: rgba(255, 255, 255, 0.25) !important;
  color: #ffffff !important;
  border: none !important;
}
#modalDirectDebtorPull .badge-acc {
  font-family: monospace;
  font-size: 11.5px;
  font-weight: 600;
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  color: #0f172a;
  padding: 2px 6px;
  border-radius: 4px;
}

/* Patient-Level Inspection Modal & Interactive Case Badges */
.hos-clickable-pttypename {
  cursor: pointer;
  transition: color 0.15s ease;
}
.hos-clickable-pttypename:hover {
  color: #2563eb !important;
  text-decoration: underline;
}
.hos-btn-preview-pts {
  font-size: 12px;
  font-weight: 700;
  border-width: 1.5px;
  transition: all 0.15s ease-in-out;
  white-space: nowrap;
}
.hos-btn-preview-pts:hover {
  transform: translateY(-1px);
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12) !important;
}
/* ====================================================================
   Patient Detail Table (#tblHosPatientsPreview) - High Contrast & Crisp Styling
   ==================================================================== */
#modalHosPatientPreview {
  z-index: 10070 !important;
}
#modalHosPatientPreview .hos-sub-table-wrapper {
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  background: #ffffff;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.05);
}
#modalHosPatientPreview #tblHosPatientsPreview {
  font-size: 12.5px !important;
  margin-bottom: 0;
  border-collapse: separate;
  border-spacing: 0;
  color: #0f172a !important;
}
#modalHosPatientPreview #tblHosPatientsPreview thead {
  position: sticky;
  top: 0;
  z-index: 10;
}
#modalHosPatientPreview #tblHosPatientsPreview thead th {
  background: #1e293b !important;
  color: #ffffff !important;
  font-weight: 700 !important;
  font-size: 12.5px !important;
  text-align: center;
  vertical-align: middle;
  padding: 0.75rem 0.55rem !important;
  border: none !important;
  border-bottom: 2px solid #0f172a !important;
  border-right: 1px solid rgba(255, 255, 255, 0.15) !important;
  white-space: nowrap;
  letter-spacing: 0.2px;
}
#modalHosPatientPreview #tblHosPatientsPreview th,
#modalHosPatientPreview #tblHosPatientsPreview td {
  white-space: nowrap !important;
  vertical-align: middle !important;
}
#modalHosPatientPreview #tblHosPatientsPreview thead th:last-child {
  border-right: none !important;
}
#modalHosPatientPreview #tblHosPatientsPreview thead th.sortable {
  cursor: pointer;
  user-select: none;
  transition: background-color 0.15s ease;
}
#modalHosPatientPreview #tblHosPatientsPreview thead th.sortable:hover {
  background-color: #334155 !important;
}
#modalHosPatientPreview #tblHosPatientsPreview thead th .sort-icon {
  font-size: 13px;
  margin-left: 4px;
  vertical-align: middle;
  opacity: 0.6;
  transition: opacity 0.15s ease, color 0.15s ease;
}
#modalHosPatientPreview #tblHosPatientsPreview thead th.sorted-asc .sort-icon,
#modalHosPatientPreview #tblHosPatientsPreview thead th.sorted-desc .sort-icon {
  opacity: 1;
  color: #fef08a !important;
}
#modalHosPatientPreview #tblHosPatientsPreview tbody tr:nth-child(even) {
  background-color: #f8fafc;
}
#modalHosPatientPreview #tblHosPatientsPreview tbody tr:nth-child(odd) {
  background-color: #ffffff;
}
#modalHosPatientPreview #tblHosPatientsPreview tbody tr:hover {
  background-color: #e2e8f0 !important;
}
#modalHosPatientPreview #tblHosPatientsPreview tbody td {
  padding: 0.6rem 0.65rem;
  vertical-align: middle;
  border-bottom: 1px solid #e2e8f0;
  font-size: 12.5px !important;
  color: #0f172a !important;
  white-space: nowrap !important;
}
#modalHosPatientPreview #tblHosPatientsPreview .form-check-input {
  cursor: pointer;
  width: 1.15rem;
  height: 1.15rem;
  border: 2px solid #94a3b8;
}
#modalHosPatientPreview #tblHosPatientsPreview .form-check-input:checked {
  background-color: #2563eb;
  border-color: #2563eb;
}
#modalHosPatientPreview #tblHosPatientsPreview tr.hos-row-excluded {
  background-color: #fff1f2 !important;
  opacity: 0.65;
}
#modalHosPatientPreview #tblHosPatientsPreview tr.hos-row-excluded:hover {
  background-color: #ffe4e6 !important;
  opacity: 0.9;
}
.hos-badge-excluded {
  font-size: 11px !important;
  background-color: #fef3c7 !important;
  color: #92400e !important;
  border: 1px solid #fcd34d !important;
}
/* Enhanced High-Contrast Cells in Sub-Modal Table */
.hos-cell-idx {
  font-weight: 700;
  color: #475569;
  background: #f1f5f9;
  border-radius: 6px;
  display: inline-block;
  min-width: 26px;
  padding: 1px 5px;
  font-size: 11.5px;
}
.hos-cell-vn {
  font-family: inherit;
  font-weight: 700;
  color: #0f172a;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.2px;
}
.hos-cell-hn {
  font-family: inherit;
  font-weight: 700;
  color: #1d4ed8;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.2px;
}
.hos-cell-name {
  font-weight: 700;
  color: #0f172a;
}
.hos-cell-cid {
  font-family: inherit;
  font-weight: 700;
  color: #1e293b;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.3px;
  white-space: nowrap !important;
}
.hos-cell-pdx {
  font-family: monospace;
  font-weight: 700;
  color: #1e293b;
  background-color: #f1f5f9;
  border: 1px solid #cbd5e1;
  padding: 2px 7px;
  border-radius: 4px;
}
.hos-cell-debit-positive {
  font-weight: 700;
  color: #15803d !important;
}
.hos-cell-debit-zero {
  font-weight: 600;
  color: #64748b !important;
}
</style>

<div class="modal fade" id="modalDirectDebtorPull" tabindex="-1" aria-labelledby="modalDirectDebtorPullLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-fullscreen modal-dialog-scrollable" role="document">
    <div class="modal-content">
      
      <!-- Modal Header -->
      <div class="modal-header d-flex justify-content-between align-items-center py-2 px-3 px-md-4 bg-white border-bottom shadow-xs">
        <div class="d-flex align-items-center gap-3">
          <div class="hos-modal-icon">
            <i class='bx bx-cloud-download'></i>
          </div>
          <div>
            <div class="d-flex align-items-center gap-2">
              <h5 class="modal-title fw-bold text-dark m-0" id="modalDirectDebtorPullLabel" style="font-size: 16px;">
                ดึงข้อมูลลูกหนี้ตรงจาก HOSxP
              </h5>
            </div>
            <small class="text-muted" style="font-size: 12px;">ดึงข้อมูลผู้ป่วยนอก (OPD) และผู้ป่วยใน (IPD) ตรงสู่ eDHS</small>
          </div>
        </div>

        <!-- Segmented Tab Navigation: สวยมาตรฐาน จัดวางบน Header อย่างลงตัว -->
        <div class="d-flex align-items-center gap-3">
          <div class="hos-header-tab-wrapper">
            <ul class="nav nav-pills hos-header-tab-pills m-0 p-1" id="hosTab" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active d-flex align-items-center gap-1.5" id="hos-pull-tab" data-bs-toggle="pill" data-bs-target="#hos-pull-pane" type="button" role="tab">
                  <i class='bx bx-cloud-download fs-5'></i> <span>นำเข้าข้อมูลลูกหนี้</span>
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link d-flex align-items-center gap-1.5" id="hos-delete-tab" data-bs-toggle="pill" data-bs-target="#hos-delete-pane" type="button" role="tab">
                  <i class='bx bx-trash fs-5'></i> <span>ลบข้อมูลลูกหนี้ปลอดภัย</span>
                </button>
              </li>
            </ul>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      </div>

      <!-- Modal Body -->
      <div class="modal-body bg-light p-3 p-md-4">
        
        <div class="tab-content" id="hosTabContent">
          
          <!-- ====================================================================
               TAB 1: นำเข้าข้อมูลลูกหนี้ (Direct Ingestion)
               ==================================================================== -->
          <div class="tab-pane fade show active" id="hos-pull-pane" role="tabpanel">
            
            <!-- Control Card -->
            <div class="hos-control-card mb-3">
              <div class="row g-3 align-items-end">
                
                <!-- เลือกโหมดช่วงเวลา -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-calendar-event text-primary me-1'></i> โหมดช่วงเวลา</label>
                  <div class="d-flex gap-3 mt-1">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="hos_date_mode" id="hos_mode_month" value="month" checked onchange="toggleHosDateMode()">
                      <label class="form-check-label fw-semibold" for="hos_mode_month">รายเดือน</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="hos_date_mode" id="hos_mode_range" value="range" onchange="toggleHosDateMode()">
                      <label class="form-check-label fw-semibold" for="hos_mode_range">ช่วงวันที่</label>
                    </div>
                  </div>
                </div>

                <!-- Input โหมดรายเดือน (Hybrid Month Picker Rule 85) -->
                <div class="col-12 col-md-4" id="hos_month_group">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-calendar text-primary me-1'></i> งวดเดือน (เช่น 8-2026)</label>
                  <div class="input-group">
                    <input type="text" class="form-control fw-semibold" id="hos_month_input" placeholder="เช่น 8-2026" list="dl_hos_months" oninput="clearHosPreview()" onchange="clearHosPreview()">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="เลือกเดือนเร็ว">
                      📅
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" id="dd_hos_quick_months">
                      <!-- Dropdown items will be populated by JS -->
                    </ul>
                  </div>
                  <datalist id="dl_hos_months">
                    <!-- Populated by JS -->
                  </datalist>
                </div>

                <!-- Input โหมดช่วงวันที่ (Range) -->
                <div class="col-12 col-md-4" id="hos_range_group" style="display: none;">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-calendar-check text-primary me-1'></i> เลือกช่วงวันที่ (จาก - ถึง)</label>
                  <div class="input-group">
                    <input type="text" class="form-control hos-thai-datepicker fw-semibold text-center" id="hos_date_start" placeholder="วว/ดด/ปปปป" autocomplete="off" onchange="clearHosPreview()">
                    <span class="input-group-text bg-light text-muted px-2">ถึง</span>
                    <input type="text" class="form-control hos-thai-datepicker fw-semibold text-center" id="hos_date_end" placeholder="วว/ดด/ปปปป" autocomplete="off" onchange="clearHosPreview()">
                  </div>
                </div>

                <!-- เลือกประเภทผู้ป่วย OPD / IPD -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-user-pin text-primary me-1'></i> ประเภทผู้ป่วย</label>
                  <div class="d-flex gap-3 mt-1">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="chk_hos_opd" checked onchange="clearHosPreview()">
                      <label class="form-check-label fw-bold text-primary" for="chk_hos_opd">ผู้ป่วยนอก (OPD)</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="chk_hos_ipd" checked onchange="clearHosPreview()">
                      <label class="form-check-label fw-bold text-success" for="chk_hos_ipd">ผู้ป่วยใน (IPD)</label>
                    </div>
                  </div>
                </div>

                <!-- ปุ่มเริ่ม Preview -->
                <div class="col-12 col-md-2 text-end">
                  <button type="button" class="btn btn-primary w-100 fw-bold d-flex align-items-center justify-content-center gap-1 shadow-sm py-2" id="btnPreviewHos" onclick="loadHosPreview()">
                    <i class='bx bx-search-alt fs-5'></i> <span>ตรวจสอบยอด</span>
                  </button>
                </div>

              </div>
            </div>

            <!-- กล่องแสดงสถานะโหลด (Loading Spinner) -->
            <div id="hosLoadingBox" class="text-center py-5" style="display: none;">
              <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
              <h6 class="fw-bold text-dark">กำลังเชื่อมต่อและดึงข้อมูลสรุปจาก HOSxP...</h6>
              <p class="text-muted small m-0">ระบบกำลังคำนวณสรุปยอดลูกหนี้แยกตามสิทธิและผังบัญชี กรุณารอสักครู่</p>
            </div>

            <!-- กล่องผลลัพธ์ Live Preview (ซ่อนไว้จนกว่าจะกดตรวจสอบยอด) -->
            <div id="hosPreviewContainer" style="display: none;">
              
              <!-- KPI Summary Cards (Compact Typography & Sleek Layout) -->
              <div class="row g-2 mb-2">
                <!-- การ์ด 1: ผู้ป่วยนอก (OPD) -->
                <div class="col-12 col-md-4">
                  <div class="hos-metric-card hos-card-opd" style="cursor: pointer;" onclick="filterHosType('OPD')" title="คลิกเพื่อดูเฉพาะผู้ป่วยนอก (OPD)">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <div class="d-flex align-items-center gap-2">
                        <span class="hos-metric-icon"><i class='bx bx-user-plus'></i></span>
                        <span class="hos-metric-title">ผู้ป่วยนอก (OPD)</span>
                      </div>
                      <span class="hos-badge-cases" id="badge_hos_opd_cases">0 เคส</span>
                    </div>
                    <div class="hos-metric-val mb-1" id="val_hos_opd_debit">0.00 ฿</div>
                    <div class="hos-metric-sub" id="sub_hos_opd_income"><i class='bx bx-receipt text-secondary me-1'></i>ค่าใช้จ่าย: 0.00 ฿</div>
                  </div>
                </div>

                <!-- การ์ด 2: ผู้ป่วยใน (IPD) -->
                <div class="col-12 col-md-4">
                  <div class="hos-metric-card hos-card-ipd" style="cursor: pointer;" onclick="filterHosType('IPD')" title="คลิกเพื่อดูเฉพาะผู้ป่วยใน (IPD)">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <div class="d-flex align-items-center gap-2">
                        <span class="hos-metric-icon"><i class='bx bx-hotel'></i></span>
                        <span class="hos-metric-title">ผู้ป่วยใน (IPD)</span>
                      </div>
                      <span class="hos-badge-cases" id="badge_hos_ipd_cases">0 เคส</span>
                    </div>
                    <div class="hos-metric-val mb-1" id="val_hos_ipd_debit">0.00 ฿</div>
                    <div class="hos-metric-sub" id="sub_hos_ipd_income"><i class='bx bx-receipt text-secondary me-1'></i>ค่าใช้จ่าย: 0.00 ฿</div>
                  </div>
                </div>

                <!-- การ์ด 3: รวมทั้งหมด -->
                <div class="col-12 col-md-4">
                  <div class="hos-metric-card hos-card-total" style="cursor: pointer;" onclick="filterHosType('all')" title="คลิกเพื่อดูข้อมูลทั้งหมด">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <div class="d-flex align-items-center gap-2">
                        <span class="hos-metric-icon"><i class='bx bx-coin-stack'></i></span>
                        <span class="hos-metric-title">รวมทั้งหมด</span>
                      </div>
                      <span class="hos-badge-cases" id="badge_hos_total_cases">0 เคส</span>
                    </div>
                    <div class="hos-metric-val mb-1" id="val_hos_total_debit">0.00 ฿</div>
                    <div class="d-flex justify-content-between align-items-center">
                      <div class="hos-metric-sub" id="sub_hos_total_income"><i class='bx bx-calculator text-secondary me-1'></i>ค่าใช้จ่ายรวม: 0.00 ฿</div>
                      <span class="hos-badge-exec" id="hos_exec_badge">⚡ 0.00s</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Alert แจ้งเตือนสิทธิที่ถูกล็อกทางการเงิน (มีบิล/ตั้งลูกหนี้แล้ว) -->
              <div id="hos_locked_alert_box" class="alert alert-danger border-danger gap-3 align-items-start mb-3" style="display: none !important;">
                <i class='bx bx-lock-alt fs-3 text-danger flex-shrink-0 mt-1'></i>
                <div>
                  <h6 class="fw-bold text-danger mb-1"><i class='bx bx-shield-quarter'></i> ระบบล็อกความปลอดภัยทางการเงิน (ห้ามนำเข้าซ้ำเด็ดขาด)</h6>
                  <p class="small text-dark mb-0" id="hos_locked_alert_text">
                    ตรวจพบสิทธิการรักษาที่มีการ <strong>ออกใบเสร็จรับเงิน</strong> หรือ <strong>ยืนยันตั้งลูกหนี้แล้ว</strong> ในระบบ eDHS สิทธิเหล่านี้จะถูกล็อกไม่ให้เลือกนำเข้า เพื่อป้องกันการบันทึกทับหรือทำให้ยอดทางบัญชีเสียหาย 100%
                  </p>
                </div>
              </div>

              <!-- Action Bar & Rights Filter Header with OPD / IPD Tabs -->
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="d-flex align-items-center flex-wrap gap-2">
                  <!-- OPD / IPD / ยังไม่ผูกผัง Filter Tabs -->
                  <ul class="nav nav-pills hos-type-filter-pills" id="hosTypeFilterTabs">
                    <li class="nav-item">
                      <button class="nav-link active" id="tab_btn_all" type="button" onclick="filterHosType('all')">
                        <i class='bx bx-list-ul me-1'></i> ทั้งหมด <span class="badge bg-secondary rounded-pill ms-1" id="tab_badge_all">0</span>
                      </button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link text-primary" id="tab_btn_opd" type="button" onclick="filterHosType('OPD')">
                        <i class='bx bx-user-plus me-1'></i> ผู้ป่วยนอก (OPD) <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill ms-1" id="tab_badge_opd">0</span>
                      </button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link text-success" id="tab_btn_ipd" type="button" onclick="filterHosType('IPD')">
                        <i class='bx bx-hotel me-1'></i> ผู้ป่วยใน (IPD) <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill ms-1" id="tab_badge_ipd">0</span>
                      </button>
                    </li>
                    <li class="nav-item">
                      <button class="nav-link text-warning" id="tab_btn_unmapped" type="button" onclick="filterHosType('unmapped')">
                        <i class='bx bx-error-circle me-1'></i> ยังไม่ผูกผัง <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill ms-1" id="tab_badge_unmapped">0</span>
                      </button>
                    </li>
                  </ul>
                  <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1" id="hos_selected_summary">เลือกแล้ว: 0 สิทธิ</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <div class="input-group input-group-sm" style="width: 210px;">
                    <span class="input-group-text bg-white"><i class='bx bx-search'></i></span>
                    <input type="text" class="form-control" id="hos_table_search" placeholder="ค้นหาสิทธิหรือผัง..." onkeyup="filterHosTable()">
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-primary" onclick="setAllHosCheckboxes(true)" title="เลือกสิทธิที่เปิดทั้งหมด">
                    <i class='bx bx-check-double'></i> เลือกทั้งหมด
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setAllHosCheckboxes(false)" title="ยกเลิกการเลือกทั้งหมด">
                    <i class='bx bx-x'></i> ยกเลิกทั้งหมด
                  </button>
                </div>
              </div>

              <!-- ข้อความแนะนำสำหรับแท็บยังไม่ผูกผัง (Unmapped Notice Banner) -->
              <div id="hos_unmapped_notice_box" class="alert alert-warning align-items-center justify-content-between p-2 mb-2" style="display: none; background-color: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px;">
                <div class="d-flex align-items-center gap-2">
                  <i class='bx bx-info-circle fs-4 text-warning flex-shrink-0'></i>
                  <span class="small fw-semibold text-dark">สิทธิการรักษาในแท็บนี้ยังไม่ได้กำหนดผังบัญชีจาก HOSxP ท่านสามารถเลือกผังลูกหนี้จากตาราง <code>tb_code</code> ได้ทันที ระบบจะบันทึกการจับคู่ลง config อัตโนมัติ</span>
                </div>
              </div>

              <!-- Rights Summary Table -->
              <div class="table-responsive hos-preview-table-wrapper mb-3">
                <table class="table table-hover align-middle mb-0" id="tblHosRights">
                  <thead>
                    <tr>
                      <th class="text-center" style="width: 44px;">
                        <input type="checkbox" class="form-check-input m-0" id="chk_select_all_header" checked onchange="toggleAllHosHeader(this)" title="เลือก/ยกเลิกทั้งหมด">
                      </th>
                      <th class="text-center sortable" style="width: 75px;" data-col="type" onclick="sortHosTable('type')" title="คลิกเพื่อเรียงลำดับ">
                        ประเภท <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-center sortable" style="width: 85px;" data-col="pttype" onclick="sortHosTable('pttype')" title="คลิกเพื่อเรียงลำดับ">
                        รหัสสิทธิ <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-start sortable" data-col="pttypename" onclick="sortHosTable('pttypename')" title="คลิกเพื่อเรียงลำดับ">
                        ชื่อสิทธิการรักษา (HOSxP) <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-center sortable" style="width: 140px;" data-col="accountcode" onclick="sortHosTable('accountcode')" title="คลิกเพื่อเรียงลำดับ">
                        รหัสผังบัญชี <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-start sortable" style="min-width: 200px;" data-col="accountname" onclick="sortHosTable('accountname')" title="คลิกเพื่อเรียงลำดับ">
                        ชื่อผังบัญชีลูกหนี้ <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-end sortable" style="width: 100px;" data-col="cases" onclick="sortHosTable('cases')" title="คลิกเพื่อเรียงลำดับ">
                        จำนวนเคส <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-end sortable" style="width: 130px;" data-col="income" onclick="sortHosTable('income')" title="คลิกเพื่อเรียงลำดับ">
                        ค่าใช้จ่าย <span class="text-light-muted">(฿)</span> <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                      <th class="text-end sortable" style="width: 140px;" data-col="debit" onclick="sortHosTable('debit')" title="คลิกเพื่อเรียงลำดับ">
                        ยอดลูกหนี้ <span class="text-light-muted">(฿)</span> <i class='bx bx-sort-alt-2 sort-icon'></i>
                      </th>
                    </tr>
                  </thead>
                  <tbody id="tbodyHosRights">
                    <!-- Dynamic Rows Generated by JS -->
                  </tbody>
                </table>
              </div>

              <!-- Progress Box ระหว่างนำเข้าแบบ Chunk -->
              <div id="hosProgressBox" class="hos-progress-card" style="display: none;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <div class="d-flex align-items-center gap-2">
                    <div class="spinner-border spinner-border-sm text-success" role="status"></div>
                    <span class="fw-bold text-dark" id="hosProgressStatusText">กำลังเริ่มต้นการประมวลผล...</span>
                  </div>
                  <span class="fw-bold text-success fs-5" id="hosProgressPercentText">0%</span>
                </div>
                <div class="progress" style="height: 18px; border-radius: 9px;">
                  <div id="hosProgressBarInner" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                  <span id="hosProgressDetailText">ประมวลผล 0 / 0 รายการ</span>
                  <div class="d-flex gap-3">
                    <span class="text-primary fw-semibold"><i class='bx bx-plus-circle'></i> บันทึกใหม่: <span id="cntHosInserted">0</span></span>
                    <span class="text-warning fw-semibold"><i class='bx bx-skip-next-circle'></i> ข้าม (ตั้งหนี้/มีบิลแล้ว): <span id="cntHosSkipped">0</span></span>
                    <span class="text-secondary fw-semibold"><i class='bx bx-refresh'></i> อัปเดต: <span id="cntHosUpdated">0</span></span>
                  </div>
                </div>
              </div>

            </div>

          </div>

          <!-- ====================================================================
               TAB 2: ลบข้อมูลลูกหนี้ปลอดภัย (Safe Rollback)
               ==================================================================== -->
          <div class="tab-pane fade" id="hos-delete-pane" role="tabpanel">
            <div class="hos-control-card">
              
              <div class="alert alert-warning d-flex gap-3 align-items-start mb-4 shadow-sm" style="background-color: #fffbeb; border: 1px solid #fcd34d; border-left: 6px solid #d97706; border-radius: 12px; padding: 1.25rem 1.4rem;">
                <div style="width: 44px; height: 44px; border-radius: 10px; background-color: #fef3c7; border: 1px solid #fde68a; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #b45309; font-size: 26px;">
                  <i class='bx bx-shield-quarter'></i>
                </div>
                <div class="flex-grow-1">
                  <h6 class="fw-bold mb-2" style="color: #78350f; font-size: 16px;">
                    มาตรฐานความปลอดภัยทางการเงินและการควบคุมลูกหนี้
                  </h6>
                  <p class="mb-0" style="color: #0f172a; font-size: 14px; line-height: 1.7;">
                    ระบบจะตรวจสอบข้ามทุกตารางหลัก ได้แก่ <strong style="color: #0f172a;">ผังลูกหนี้สิทธิ</strong> (ข้อมูลใบเสร็จรับเงิน), <strong style="color: #0f172a;">ทะเบียนคุมลูกหนี้</strong>, <strong style="color: #0f172a;">ประวัติการรับชำระ</strong>, <strong style="color: #0f172a;">ตารางแยกรับชำระ CR</strong>, และ <strong style="color: #0f172a;">ตารางแยกรับชำระประกันสังคม</strong> 
                    หากตรวจพบเคสที่มีการออกใบเสร็จหรือรับชำระเงินแล้ว ระบบจะ <span class="badge bg-danger text-white fw-bold px-2 py-1 align-middle" style="font-size: 13px;">แจ้งเตือนและให้ตรวจสอบยืนยันก่อนเสมอ</span> โดยสามารถเลือกลบเฉพาะรายการที่ยังไม่ออกใบเสร็จ หรือยืนยันลบทั้งหมดได้ตามความต้องการ
                  </p>
                </div>
              </div>

              <div class="row g-3 align-items-end">
                <!-- เลือกโหมดช่วงเวลา -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-calendar-event text-danger me-1'></i> โหมดช่วงเวลา</label>
                  <div class="d-flex gap-3 mt-1">
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="hos_delete_date_mode" id="hos_delete_mode_month" value="month" checked onchange="toggleHosDeleteDateMode()">
                      <label class="form-check-label fw-semibold" for="hos_delete_mode_month">รายเดือน</label>
                    </div>
                    <div class="form-check">
                      <input class="form-check-input" type="radio" name="hos_delete_date_mode" id="hos_delete_mode_range" value="range" onchange="toggleHosDeleteDateMode()">
                      <label class="form-check-label fw-semibold" for="hos_delete_mode_range">ช่วงวันที่</label>
                    </div>
                  </div>
                </div>

                <!-- Input โหมดรายเดือน -->
                <div class="col-12 col-md-3" id="hos_delete_month_group">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-calendar text-danger me-1'></i> งวดเดือนที่ต้องการลบ</label>
                  <div class="input-group">
                    <input type="text" class="form-control fw-semibold" id="hos_delete_month" placeholder="เช่น 8-2026" list="dl_hos_months" onchange="loadDeleteAccountsDropdown(false); if(document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none'){ loadDeletePatientsTable(); }">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="เลือกเดือนเร็ว">
                      📅
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" id="dd_hos_delete_quick_months">
                      <!-- Populated by JS -->
                    </ul>
                  </div>
                </div>

                <!-- Input โหมดช่วงวันที่ (Range) -->
                <div class="col-12 col-md-3" id="hos_delete_range_group" style="display: none;">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-calendar-check text-danger me-1'></i> เลือกช่วงวันที่ (จาก - ถึง)</label>
                  <div class="input-group">
                    <input type="text" class="form-control hos-thai-datepicker fw-semibold text-center" id="hos_delete_date_start" placeholder="วว/ดด/ปปปป" autocomplete="off" onchange="loadDeleteAccountsDropdown(false); if(document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none'){ loadDeletePatientsTable(); }">
                    <span class="input-group-text bg-light text-muted px-2">ถึง</span>
                    <input type="text" class="form-control hos-thai-datepicker fw-semibold text-center" id="hos_delete_date_end" placeholder="วว/ดด/ปปปป" autocomplete="off" onchange="loadDeleteAccountsDropdown(false); if(document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none'){ loadDeletePatientsTable(); }">
                  </div>
                </div>

                <!-- ประเภทผู้ป่วย -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-user text-danger me-1'></i> ประเภทผู้ป่วย</label>
                  <select class="form-select fw-semibold" id="hos_delete_patient_type" onchange="loadDeleteAccountsDropdown(true); if(document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none'){ loadDeletePatientsTable(); }">
                    <option value="both" selected>ทั้งหมด (OPD และ IPD)</option>
                    <option value="opd">เฉพาะผู้ป่วยนอก (OPD)</option>
                    <option value="ipd">เฉพาะผู้ป่วยใน (IPD)</option>
                  </select>
                </div>

                <!-- เลือกผังบัญชี -->
                <div class="col-12 col-md-3">
                  <label class="form-label fw-bold text-dark mb-1"><i class='bx bx-filter-alt text-secondary me-1'></i> เลือกผังบัญชี</label>
                  <select class="form-select fw-semibold" id="hos_delete_acc" onchange="if(document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none'){ loadDeletePatientsTable(); }">
                    <option value="">ทั้งหมด (ทุกผังบัญชี)</option>
                    <?php if (!empty($hos_del_accounts['opd'])): ?>
                      <optgroup label="-- ผังบัญชีผู้ป่วยนอก (OPD) --">
                        <?php foreach ($hos_del_accounts['opd'] as $acc): ?>
                          <option value="<?= htmlspecialchars($acc['code']) ?>">
                            <?= htmlspecialchars($acc['code']) ?> - <?= htmlspecialchars($acc['name']) ?>
                          </option>
                        <?php endforeach; ?>
                      </optgroup>
                    <?php endif; ?>
                    <?php if (!empty($hos_del_accounts['ipd'])): ?>
                      <optgroup label="-- ผังบัญชีผู้ป่วยใน (IPD) --">
                        <?php foreach ($hos_del_accounts['ipd'] as $acc): ?>
                          <option value="<?= htmlspecialchars($acc['code']) ?>">
                            <?= htmlspecialchars($acc['code']) ?> - <?= htmlspecialchars($acc['name']) ?>
                          </option>
                        <?php endforeach; ?>
                      </optgroup>
                    <?php endif; ?>
                  </select>
                </div>

                <!-- ปุ่มการทำงาน -->
                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center mt-4 pt-3 border-top">
                  <div class="small text-muted mb-2 mb-md-0">
                    <i class='bx bx-info-circle text-primary me-1'></i> ผังบัญชีจะกรองเฉพาะที่มีข้อมูลในงวดเดือนที่เลือก และรองรับการเลือกลบรายบุคคลอย่างปลอดภัย
                  </div>
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger px-3 py-2 fw-semibold" id="btnSafeDeleteHos" onclick="executeSafeDeleteHos()">
                      <i class='bx bx-trash me-1'></i> ตรวจสอบและลบทั้งชุด (Batch)
                    </button>
                    <button type="button" class="btn btn-primary px-4 py-2 fw-bold shadow-sm" id="btnSearchDeleteHos" onclick="loadDeletePatientsTable()">
                      <i class='bx bx-search-alt me-1'></i> ค้นหารายการลูกหนี้
                    </button>
                  </div>
                </div>
              </div>

            </div>

            <!-- Container ตารางรายชื่อลูกหนี้สำหรับลบรายบุคคล -->
            <div id="hos_delete_table_container" class="mt-3" style="display: none;">
              <!-- Metric Summary Cards -->
              <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                  <div class="card border-0 shadow-sm p-3 rounded-3" style="background: #f8fafc; border-left: 4px solid #3b82f6 !important;">
                    <div class="text-muted small fw-semibold">รายการลูกหนี้ทั้งหมด</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                      <span class="fs-4 fw-bold text-dark" id="hos_del_total_cases">0</span>
                      <span class="small text-muted">รายการ</span>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-3">
                  <div class="card border-0 shadow-sm p-3 rounded-3" style="background: #f0fdf4; border-left: 4px solid #10b981 !important;">
                    <div class="text-success small fw-semibold"><i class='bx bx-check-shield me-1'></i> ปลอดภัย ลบได้</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                      <span class="fs-4 fw-bold text-success" id="hos_del_unbilled_cases">0</span>
                      <span class="small text-muted">รายการ</span>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-3">
                  <div class="card border-0 shadow-sm p-3 rounded-3" style="background: #fef2f2; border-left: 4px solid #ef4444 !important;">
                    <div class="text-danger small fw-semibold"><i class='bx bx-lock-alt me-1'></i> ล็อคความปลอดภัย (มีบิล)</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                      <span class="fs-4 fw-bold text-danger" id="hos_del_billed_cases">0</span>
                      <span class="small text-muted">รายการ</span>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-3">
                  <div class="card border-0 shadow-sm p-3 rounded-3" style="background: #f8fafc; border-left: 4px solid #8b5cf6 !important;">
                    <div class="text-muted small fw-semibold">ยอดลูกหนี้รวม</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                      <span class="fs-4 fw-bold text-primary" id="hos_del_total_amount">0.00</span>
                      <span class="small text-muted">บาท</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Table Card -->
              <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
                <!-- Toolbar -->
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="d-flex align-items-center flex-wrap gap-2">
                    <!-- Status Filter Radio -->
                    <div class="btn-group btn-group-sm" role="group" aria-label="Status Filter">
                      <input type="radio" class="btn-check" name="hos_del_filter_status" id="hos_del_filter_all" value="all" checked onchange="filterHosDeletePatientTable()">
                      <label class="btn btn-outline-secondary fw-semibold" for="hos_del_filter_all">ทั้งหมด</label>

                      <input type="radio" class="btn-check" name="hos_del_filter_status" id="hos_del_filter_unbilled" value="unbilled" onchange="filterHosDeletePatientTable()">
                      <label class="btn btn-outline-success fw-semibold" for="hos_del_filter_unbilled"><i class='bx bx-check-shield me-1'></i> เฉพาะที่ลบได้</label>

                      <input type="radio" class="btn-check" name="hos_del_filter_status" id="hos_del_filter_billed" value="billed" onchange="filterHosDeletePatientTable()">
                      <label class="btn btn-outline-danger fw-semibold" for="hos_del_filter_billed"><i class='bx bx-lock-alt me-1'></i> เฉพาะที่มีบิล (ล็อค)</label>
                    </div>

                    <span class="badge bg-light text-dark border ms-1">
                      เลือกแล้ว: <strong id="hos_del_selected_count" class="text-danger">0</strong> รายการ
                    </span>
                  </div>

                  <div class="d-flex align-items-center gap-2">
                    <!-- Search Box -->
                    <div class="input-group input-group-sm" style="width: 260px;">
                      <span class="input-group-text bg-white"><i class='bx bx-search text-muted'></i></span>
                      <input type="text" class="form-control" id="hos_del_search_input" placeholder="ค้นหา HN, ชื่อ, VN/AN, ผัง..." onkeyup="filterHosDeletePatientTable()">
                      <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('hos_del_search_input').value=''; filterHosDeletePatientTable();" title="ล้างการค้นหา"><i class='bx bx-x'></i></button>
                    </div>

                    <!-- Delete Selected Button -->
                    <button type="button" class="btn btn-danger btn-sm px-3 fw-bold shadow-xs" id="btnDeleteSelectedPatients" onclick="deleteSelectedPatients()" disabled>
                      <i class='bx bx-trash me-1'></i> ลบเฉพาะรายการที่เลือก (<span id="hos_del_btn_count">0</span> ราย)
                    </button>
                  </div>
                </div>

                <!-- Loading Spinner -->
                <div id="hos_del_loading_box" class="text-center py-5 bg-white" style="display: none;">
                  <div class="spinner-border text-danger mb-3" style="width: 2.5rem; height: 2.5rem;" role="status"></div>
                  <h6 class="fw-bold text-dark">กำลังค้นหาและตรวจสอบความปลอดภัยของรายการลูกหนี้...</h6>
                  <p class="text-muted small m-0">ระบบกำลังสแกนใบเสร็จ, การรับชำระ และรายการแยกรับชำระ CR / ประกันสังคม</p>
                </div>

                <!-- Table Content -->
                <div id="hos_del_table_wrapper" class="table-responsive" style="max-height: calc(100vh - 430px); overflow-y: auto;">
                  <table class="table table-hover align-middle mb-0" id="tblHosDeletePatients">
                    <thead class="table-light sticky-top" style="z-index: 5;">
                      <tr>
                        <th class="text-center" style="width: 42px; min-width: 42px;">
                          <input type="checkbox" class="form-check-input" id="chkHosDelSelectAll" onchange="toggleAllHosDelCheckboxes(this)" title="เลือก/ยกเลิกทั้งหมด">
                        </th>
                        <th class="text-center" style="width: 45px; min-width: 45px;">#</th>
                        <th class="text-center" style="min-width: 110px;">วันที่รับบริการ</th>
                        <th class="text-center" style="min-width: 75px;">ประเภท</th>
                        <th class="text-center" style="min-width: 115px;">VN / AN</th>
                        <th class="text-center" style="min-width: 85px;">HN</th>
                        <th class="text-start" style="min-width: 180px;">ชื่อ - สกุล ผู้ป่วย</th>
                        <th class="text-start" style="min-width: 140px;">สิทธิการรักษา</th>
                        <th class="text-start" style="min-width: 180px;">ผังบัญชี</th>
                        <th class="text-end" style="min-width: 105px;">ยอดลูกหนี้ (฿)</th>
                        <th class="text-center" style="min-width: 155px;">สถานะทางการเงิน</th>
                        <th class="text-center" style="width: 70px; min-width: 70px;">จัดการ</th>
                      </tr>
                    </thead>
                    <tbody id="tbodyHosDeletePatients">
                      <!-- Rendered by JS -->
                    </tbody>
                  </table>
                </div>

                <!-- Table Footer Count -->
                <div class="card-footer bg-white py-2 px-3 border-top d-flex justify-content-between align-items-center small text-muted">
                  <span id="hos_del_footer_count">แสดง 0 จาก 0 รายการ</span>
                  <span id="hos_del_limit_notice" class="text-warning fw-semibold" style="display: none;">(แสดงสูงสุด 1,000 รายแรก หากต้องการดูทั้งหมด กรุณากรองระบุผังบัญชี)</span>
                </div>
              </div>
            </div>

            </div>
          </div>

        </div>

      <!-- Modal Footer -->
      <div class="modal-footer bg-white d-flex justify-content-between">
        <div>
          <small class="text-muted"><i class='bx bx-info-circle'></i> ข้อมูลจะถูกจัดเก็บตรงสู่ eDHS อย่างปลอดภัย</small>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
          <button type="button" class="btn btn-success px-4 fw-bold shadow-sm" id="btnStartPull" onclick="startHosBatchPull()" style="display: none;">
            <i class='bx bx-cloud-download me-1'></i> ยืนยันดึงข้อมูลเข้าสู่ระบบ
          </button>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- ====================================================================
     Sub-Modal: ดูรายละเอียดผู้ป่วยรายบุคคลก่อนนำเข้า (Patient-level Preview)
     ==================================================================== -->
<div class="modal fade" id="modalHosPatientPreview" tabindex="-1" aria-labelledby="modalHosPatientPreviewTitle" aria-hidden="true" style="z-index: 10070 !important;">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 96vw; width: 96vw; height: 92vh; margin: 2vh auto;">
    <div class="modal-content shadow-lg border-0" style="height: 100%; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column;">
      
      <!-- Sub-Modal Header -->
      <div class="modal-header py-2 px-3 bg-white border-bottom flex-shrink-0" style="border-bottom: 1px solid #e2e8f0 !important;">
        <div class="d-flex align-items-center gap-2 flex-grow-1">
          <div style="width: 38px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); color: #1d4ed8; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; box-shadow: 0 2px 6px rgba(37, 99, 235, 0.15);">
            <i class='bx bx-group'></i>
          </div>
          <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h6 class="modal-title fw-bold text-dark mb-0" id="modalHosPatientPreviewTitle" style="font-size: 15px;">
                รายชื่อผู้ป่วยก่อนนำเข้า (HOSxP)
              </h6>
              <span id="hos_sub_badge_type" class="badge bg-primary rounded-pill px-2 py-1">OPD</span>
              <span id="hos_sub_badge_pttype" class="badge bg-light text-dark border rounded-pill px-2 py-1 font-monospace">สิทธิ: -</span>
              <span id="hos_sub_badge_acc" class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1">ผังบัญชี: -</span>
            </div>
            <small class="text-muted" id="hos_sub_modal_subtitle" style="font-size: 12px;">ช่วงวันที่: -</small>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Sub-Modal Body -->
      <div class="modal-body p-3 bg-light d-flex flex-column flex-grow-1" style="overflow-y: auto;">
        
        <!-- Summary Cards & Search Bar Toolbar (มีระยะห่างจากหัวตารางอย่างเหมาะสม) -->
        <div class="bg-white p-3 rounded-3 border shadow-sm flex-shrink-0" style="margin-bottom: 16px !important;">
          <div class="row g-2 align-items-center">
            <!-- Stat 1: Total Cases -->
            <div class="col-auto">
              <div class="d-flex align-items-center gap-2 px-3 py-1.5 bg-light rounded-2 border" style="border-left: 3px solid #2563eb !important;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: #eff6ff; display: flex; align-items: center; justify-content: center; color: #2563eb; font-size: 18px;">
                  <i class='bx bx-user-check'></i>
                </div>
                <div>
                  <div class="text-secondary fw-semibold" style="font-size: 11px;">จำนวนผู้ป่วย</div>
                  <div class="fw-bold text-dark" style="font-size: 14px;" id="hos_sub_total_cases">0 ราย</div>
                </div>
              </div>
            </div>

            <!-- Stat 2: Total Income -->
            <div class="col-auto">
              <div class="d-flex align-items-center gap-2 px-3 py-1.5 bg-light rounded-2 border" style="border-left: 3px solid #64748b !important;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #475569; font-size: 18px;">
                  <i class='bx bx-receipt'></i>
                </div>
                <div>
                  <div class="text-secondary fw-semibold" style="font-size: 11px;">ค่าใช้จ่ายรวม</div>
                  <div class="fw-bold text-dark" style="font-size: 14px;" id="hos_sub_total_income">0.00 ฿</div>
                </div>
              </div>
            </div>

            <!-- Stat 3: Total Debit -->
            <div class="col-auto">
              <div class="d-flex align-items-center gap-2 px-3 py-1.5 bg-light rounded-2 border" style="border-left: 3px solid #16a34a !important;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: #f0fdf4; display: flex; align-items: center; justify-content: center; color: #16a34a; font-size: 18px;">
                  <i class='bx bx-wallet'></i>
                </div>
                <div>
                  <div class="text-secondary fw-semibold" style="font-size: 11px;">ยอดลูกหนี้รวม</div>
                  <div class="fw-bold text-success" style="font-size: 14px;" id="hos_sub_total_debit">0.00 ฿</div>
                </div>
              </div>
            </div>

            <!-- Spacer -->
            <div class="col"></div>

            <!-- Status Filter, Selection Status & Search -->
            <div class="col-auto d-flex align-items-center gap-2 flex-wrap">
              <!-- Selection Summary Badge & Quick Buttons -->
              <div class="d-flex align-items-center gap-1 bg-light px-2 py-1 rounded-2 border">
                <span id="hos_sub_selection_badge" class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-bold" style="font-size: 11px;">
                  <i class='bx bx-check-square me-1'></i>เลือก: <span id="hos_sub_selected_cnt">0</span> / <span id="hos_sub_eligible_cnt">0</span>
                </span>
                <span id="hos_sub_excluded_badge" class="badge bg-warning text-dark border rounded-pill px-2 py-1 fw-bold ms-1" style="font-size: 11px; display: none;">
                  <i class='bx bx-user-x me-1'></i>ยกเว้น <span id="hos_sub_excluded_cnt">0</span> ราย
                </span>
                <div class="btn-group btn-group-sm ms-1">
                  <button type="button" class="btn btn-outline-primary btn-sm fw-bold px-2 py-0.5" style="font-size: 11px;" onclick="selectAllHosPatients(true)" title="เลือกทั้งหมด">
                    <i class='bx bx-check-double'></i> เลือกทั้งหมด
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm fw-bold px-2 py-0.5" style="font-size: 11px;" onclick="selectAllHosPatients(false)" title="ยกเลิกทั้งหมด">
                    <i class='bx bx-x'></i> ยกเลิกทั้งหมด
                  </button>
                </div>
              </div>

              <!-- Status Filter Buttons -->
              <div class="btn-group btn-group-sm" role="group" id="hos_sub_status_filter_group">
                <input type="radio" class="btn-check" name="hos_sub_status_filter" id="hos_sub_filter_all" value="ALL" checked onchange="filterHosPatientTable()">
                <label class="btn btn-outline-secondary fw-bold" for="hos_sub_filter_all">ทั้งหมด (<span id="hos_sub_cnt_all">0</span>)</label>

                <input type="radio" class="btn-check" name="hos_sub_status_filter" id="hos_sub_filter_new" value="NEW" onchange="filterHosPatientTable()">
                <label class="btn btn-outline-success fw-bold" for="hos_sub_filter_new">ยังไม่เคยนำเข้า (<span id="hos_sub_cnt_new">0</span>)</label>

                <input type="radio" class="btn-check" name="hos_sub_status_filter" id="hos_sub_filter_imported" value="IMPORTED" onchange="filterHosPatientTable()">
                <label class="btn btn-outline-primary fw-bold" for="hos_sub_filter_imported">นำเข้าแล้ว (<span id="hos_sub_cnt_imported">0</span>)</label>

                <input type="radio" class="btn-check" name="hos_sub_status_filter" id="hos_sub_filter_billed" value="BILLED" onchange="filterHosPatientTable()">
                <label class="btn btn-outline-danger fw-bold" for="hos_sub_filter_billed">มีบิล/ตัดแล้ว (<span id="hos_sub_cnt_billed">0</span>)</label>
              </div>

              <!-- Search Bar -->
              <div class="input-group input-group-sm" style="width: 250px;">
                <span class="input-group-text bg-white"><i class='bx bx-search text-muted'></i></span>
                <input type="text" class="form-control" id="hos_sub_search_input" placeholder="ค้นหา HN, ชื่อ, CID, VN, โรค, รพ..." onkeyup="filterHosPatientTable()">
                <button class="btn btn-outline-secondary" type="button" onclick="document.getElementById('hos_sub_search_input').value=''; filterHosPatientTable();" title="ล้างการค้นหา"><i class='bx bx-x'></i></button>
              </div>
            </div>

          </div>
        </div>

        <!-- Sub-Modal Loading Indicator -->
        <div id="hos_sub_loading_box" class="text-center py-5 bg-white rounded-3 border my-auto">
          <div class="spinner-border text-primary mb-3" style="width: 2.5rem; height: 2.5rem;" role="status"></div>
          <h6 class="fw-bold text-dark">กำลังดึงข้อมูลรายชื่อผู้ป่วยจาก HOSxP...</h6>
          <p class="text-muted small m-0">กรุณารอสักครู่ ระบบกำลังโหลดประวัติการรับบริการและตรวจสอบสถานะใน eDHS</p>
        </div>

        <!-- Sub-Modal Table Container -->
        <div id="hos_sub_table_container" class="hos-sub-table-wrapper bg-white rounded-3 border shadow-sm flex-grow-1" style="display: none; overflow-y: auto; max-height: calc(92vh - 225px);">
          <table class="table table-hover align-middle mb-0" id="tblHosPatientsPreview">
            <thead>
              <tr>
                <th class="text-center" style="width: 42px; min-width: 42px; white-space: nowrap;">
                  <input type="checkbox" class="form-check-input" id="chkHosPatientSelectAll" title="เลือก/ยกเลิกทั้งหมด" onchange="toggleAllHosPatientCheckboxes(this)">
                </th>
                <th class="text-center sortable" style="width: 45px; white-space: nowrap;" data-col="default" onclick="sortHosPatientTable('default')" title="คลิกเพื่อเรียงตามลำดับเริ่มต้น"># <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 115px; white-space: nowrap;" data-col="vn_an" onclick="sortHosPatientTable('vn_an')" title="คลิกเพื่อเรียงลำดับ">VN / AN <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 95px; white-space: nowrap;" data-col="hn" onclick="sortHosPatientTable('hn')" title="คลิกเพื่อเรียงลำดับ">HN <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-start sortable" style="min-width: 180px; white-space: nowrap;" data-col="ptname" onclick="sortHosPatientTable('ptname')" title="คลิกเพื่อเรียงลำดับ">ชื่อ - สกุล ผู้ป่วย <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 165px; white-space: nowrap;" data-col="cid" onclick="sortHosPatientTable('cid')" title="คลิกเพื่อเรียงลำดับ">เลขบัตร ปชช. <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 110px; white-space: nowrap;" data-col="age" onclick="sortHosPatientTable('age')" title="คลิกเพื่อเรียงลำดับ">เพศ / อายุ <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 180px; white-space: nowrap;" data-col="service_date" onclick="sortHosPatientTable('service_date')" title="คลิกเพื่อเรียงลำดับ">วันที่รับบริการ <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-start sortable" style="min-width: 130px; white-space: nowrap;" data-col="department" onclick="sortHosPatientTable('department')" title="คลิกเพื่อเรียงลำดับ">แผนก / แผนกตรวจ <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 80px; white-space: nowrap;" data-col="pdx" onclick="sortHosPatientTable('pdx')" title="คลิกเพื่อเรียงลำดับ">PDX <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-end sortable" style="min-width: 105px; white-space: nowrap;" data-col="income" onclick="sortHosPatientTable('income')" title="คลิกเพื่อเรียงลำดับ">ค่าใช้จ่าย (฿) <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-end sortable" style="min-width: 105px; white-space: nowrap;" data-col="paid_money" onclick="sortHosPatientTable('paid_money')" title="คลิกเพื่อเรียงลำดับ">ต้องชำระเอง (฿) <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-end sortable" style="min-width: 95px; white-space: nowrap;" data-col="rcpt_money" onclick="sortHosPatientTable('rcpt_money')" title="คลิกเพื่อเรียงลำดับ">ชำระแล้ว (฿) <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-end sortable" style="min-width: 105px; white-space: nowrap;" data-col="debit" onclick="sortHosPatientTable('debit')" title="คลิกเพื่อเรียงลำดับ">ยอดลูกหนี้ (฿) <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-center sortable" style="min-width: 130px; white-space: nowrap;" data-col="edhs_status" onclick="sortHosPatientTable('edhs_status')" title="คลิกเพื่อเรียงลำดับ">สถานะใน eDHS <i class='bx bx-sort-alt-2 sort-icon'></i></th>
                <th class="text-start sortable" style="min-width: 180px; white-space: nowrap;" data-col="hospmain" onclick="sortHosPatientTable('hospmain')" title="คลิกเพื่อเรียงลำดับ">hosmain (ชื่อ รพ.) <i class='bx bx-sort-alt-2 sort-icon'></i></th>
              </tr>
            </thead>
            <tbody id="tbodyHosPatientsPreview">
              <!-- Dynamically populated -->
            </tbody>
          </table>
        </div>

      </div>

      <!-- Sub-Modal Footer -->
      <div class="modal-footer py-2 px-3 bg-white border-top d-flex justify-content-between flex-shrink-0" style="border-top: 1px solid #e2e8f0 !important;">
        <div class="small text-muted">
          <i class='bx bx-info-circle me-1'></i>
          <span id="hos_sub_footer_count">แสดง 0 จากทั้งหมด 0 รายการ</span>
          <span id="hos_sub_limit_notice" class="text-warning fw-semibold ms-2" style="display: none;">(แสดงสูงสุด 1,000 รายแรก)</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">
            <i class='bx bx-x me-1'></i> ปิดหน้าต่าง
          </button>
          <button type="button" class="btn btn-primary btn-sm px-3 fw-bold shadow-xs" data-bs-dismiss="modal">
            <i class='bx bx-check me-1'></i> นำการเลือกไปใช้
          </button>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
/**
 * ====================================================================================
 * Controller JavaScript สำหรับ Direct HOSxP Debtor Pull Engine
 * ====================================================================================
 */
let hosPreviewData = null;
let isPullingInProgress = false;
let hosCustomMappings = {};
let hosDebtorAccounts = [];
let hosOpdAccounts = [];
let hosIpdAccounts = [];
let hosSortColumn = '';
let hosSortDirection = 'asc';
let hosCurrentTypeTab = 'all';
let hosExcludedPatients = {}; // Key: `${type}:${pttype}` -> Object: { [vn_an]: { debit, income, ptname, hn } }

// ฟังก์ชันเริ่มต้นใช้งาน Thai Bootstrap Datepicker
// ซ่อนผลการ Preview และเคลียร์ Alert ทั้งหมดเมื่อผู้ใช้เปลี่ยนเงื่อนไขหรือเลือกเดือนใหม่
function clearHosPreview() {
  hosExcludedPatients = {};
  const previewContainer = document.getElementById('hosPreviewContainer');
  if (previewContainer) previewContainer.style.display = 'none';
  const alertBox = document.getElementById('hos_locked_alert_box');
  if (alertBox) {
    alertBox.classList.remove('d-flex');
    alertBox.style.setProperty('display', 'none', 'important');
  }
  const unmappedNotice = document.getElementById('hos_unmapped_notice_box');
  if (unmappedNotice) unmappedNotice.style.display = 'none';

  const btnStart = document.getElementById('btnStartPull');
  if (btnStart) btnStart.style.display = 'none';

  hosCurrentTypeTab = 'all';
  hosSortColumn = '';
  hosSortDirection = 'asc';
  document.querySelectorAll('#hosTypeFilterTabs .nav-link').forEach(btn => btn.classList.remove('active', 'tab-opd', 'tab-ipd', 'tab-unmapped'));
  const btnAll = document.getElementById('tab_btn_all');
  if (btnAll) btnAll.classList.add('active');
}

function initHosThaiDatePicker() {
  if (typeof $.fn.datepicker === 'undefined') {
    console.warn('bootstrap-datepicker plugin not ready');
    return;
  }
  $('.hos-thai-datepicker').datepicker({
    format: 'dd/mm/yyyy',
    language: 'th',
    autoclose: true,
    todayHighlight: true,
    orientation: 'bottom auto',
    clearBtn: false
  }).on('changeDate', function() {
    clearHosPreview();
    if (this.id === 'hos_delete_date_start' || this.id === 'hos_delete_date_end') {
      loadDeleteAccountsDropdown(false);
      if (document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none') {
        loadDeletePatientsTable();
      }
    }
  });
}

// เปิด Modal
function openDirectHosPullModal() {
  try {
    initHosMonthOptions();
    initHosThaiDatePicker();
  } catch (eInit) {
    console.warn('initHosMonthOptions error:', eInit);
  }

  var modalEl = document.getElementById('modalDirectDebtorPull');
  if (!modalEl) {
    console.error('modalDirectDebtorPull element not found in DOM');
    return;
  }

  // ย้าย element ไปต่อท้าย <body> เสมอ เพื่อป้องกัน Stacking Context ทับซ้อน
  if (modalEl.parentElement !== document.body) {
    document.body.appendChild(modalEl);
  }

  var opened = false;
  // 1. ลองเปิดด้วย Bootstrap 5 Native Modal API
  try {
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
      var modalInst = bootstrap.Modal.getOrCreateInstance ? bootstrap.Modal.getOrCreateInstance(modalEl) : new bootstrap.Modal(modalEl);
      if (modalInst) {
        modalInst.show();
        opened = true;
      }
    } else if (typeof Modal !== 'undefined' && Modal.getOrCreateInstance) {
      var modalInst = Modal.getOrCreateInstance(modalEl);
      if (modalInst) {
        modalInst.show();
        opened = true;
      }
    }
  } catch (errBs) {
    console.warn('Bootstrap Modal show failed, trying jQuery fallback:', errBs);
  }

  // 2. Fallback ด้วย jQuery Bootstrap Modal
  if (!opened && window.jQuery && typeof $('#modalDirectDebtorPull').modal === 'function') {
    $('#modalDirectDebtorPull').modal('show');
    opened = true;
  }

  // 3. ปรับระดับ z-index ของ backdrop ให้ไม่บัง Modal
  setTimeout(function() {
    $('#modalDirectDebtorPull').css('z-index', '10050');
    $('.modal-backdrop').last().css('z-index', '10040');
  }, 50);
}

// เริ่มต้นค่าตัวเลือกเดือน (Hybrid Month Picker)
function initHosMonthOptions() {
  const selectOpt = document.getElementById('selectTypeOpt');
  const inputMonth = document.getElementById('hos_month_input');
  const dlMonths = document.getElementById('dl_hos_months');
  const ddQuick = document.getElementById('dd_hos_quick_months');
  const ddDelQuick = document.getElementById('dd_hos_delete_quick_months');
  const delMonthInput = document.getElementById('hos_delete_month');
  
  // ดึงเดือนล่าสุดจาก selectTypeOpt ในหน้าหลัก
  let currentVal = '8-2026';
  if (selectOpt && selectOpt.value && selectOpt.value !== '0-0000') {
    currentVal = selectOpt.value;
  }
  
  if (inputMonth && !inputMonth.value) {
    inputMonth.value = currentVal;
  }
  if (delMonthInput && !delMonthInput.value) {
    delMonthInput.value = currentVal;
  }

  // สร้าง Datalist และ Dropdown รายเดือนย้อนหลัง 18 เดือน
  if (dlMonths && dlMonths.children.length === 0) {
    const thaiMonths = ["ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
    const now = new Date();
    let optHtml = '';
    let ddHtml = '';
    let ddDelHtml = '';

    for (let i = 0; i < 18; i++) {
      const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
      const m = d.getMonth() + 1;
      const yAd = d.getFullYear();
      const yBe = yAd + 543;
      const valStr = `${m}-${yAd}`;
      const labelStr = `${valStr} (${thaiMonths[m - 1]} ${yBe})`;
      
      optHtml += `<option value="${valStr}">${labelStr}</option>`;
      ddHtml += `<li><a class="dropdown-item" href="javascript:void(0)" onclick="setHosMonth('${valStr}')">${labelStr}</a></li>`;
      ddDelHtml += `<li><a class="dropdown-item" href="javascript:void(0)" onclick="setHosDeleteMonth('${valStr}')">${labelStr}</a></li>`;
    }

    dlMonths.innerHTML = optHtml;
    if (ddQuick) ddQuick.innerHTML = ddHtml;
    if (ddDelQuick) ddDelQuick.innerHTML = ddDelHtml;
  }

  // กำหนดวันที่เริ่มต้น-สิ้นสุด สำหรับ Range Mode เริ่มต้น (ปฏิทินไทย พ.ศ.)
  const dateStart = document.getElementById('hos_date_start');
  const dateEnd = document.getElementById('hos_date_end');
  if (dateStart && !dateStart.value) {
    const now = new Date();
    const yBe = now.getFullYear() + 543;
    const m = String(now.getMonth() + 1).padStart(2, '0');
    dateStart.value = `01/${m}/${yBe}`;
  }
  if (dateEnd && !dateEnd.value) {
    const now = new Date();
    const yBe = now.getFullYear() + 543;
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
    dateEnd.value = `${String(lastDay).padStart(2, '0')}/${m}/${yBe}`;
  }

  // กำหนดวันที่เริ่มต้น-สิ้นสุด สำหรับ Tab ลบข้อมูล (Range Mode)
  const delDateStart = document.getElementById('hos_delete_date_start');
  const delDateEnd = document.getElementById('hos_delete_date_end');
  if (delDateStart && !delDateStart.value) {
    const now = new Date();
    const yBe = now.getFullYear() + 543;
    const m = String(now.getMonth() + 1).padStart(2, '0');
    delDateStart.value = `01/${m}/${yBe}`;
  }
  if (delDateEnd && !delDateEnd.value) {
    const now = new Date();
    const yBe = now.getFullYear() + 543;
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0).getDate();
    delDateEnd.value = `${String(lastDay).padStart(2, '0')}/${m}/${yBe}`;
  }
}

function setHosMonth(val) {
  const input = document.getElementById('hos_month_input');
  if (input) input.value = val;
  clearHosPreview();
}

function setHosDeleteMonth(val) {
  const input = document.getElementById('hos_delete_month');
  if (input) {
    input.value = val;
    loadDeleteAccountsDropdown(false);
    if (document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none') {
      loadDeletePatientsTable();
    }
  }
}

// สลับโหมดวัน / เดือน ใน Tab นำเข้าข้อมูล
function toggleHosDateMode() {
  clearHosPreview();
  const isMonth = document.getElementById('hos_mode_month').checked;
  const monthGrp = document.getElementById('hos_month_group');
  const rangeGrp = document.getElementById('hos_range_group');
  
  if (isMonth) {
    monthGrp.style.display = 'block';
    rangeGrp.style.display = 'none';
  } else {
    monthGrp.style.display = 'none';
    rangeGrp.style.display = 'block';
  }
}

// สลับโหมดวัน / เดือน ใน Tab ลบข้อมูล
function toggleHosDeleteDateMode() {
  const isMonth = document.getElementById('hos_delete_mode_month').checked;
  const monthGrp = document.getElementById('hos_delete_month_group');
  const rangeGrp = document.getElementById('hos_delete_range_group');
  
  if (isMonth) {
    monthGrp.style.display = 'block';
    rangeGrp.style.display = 'none';
  } else {
    monthGrp.style.display = 'none';
    rangeGrp.style.display = 'block';
  }
  loadDeleteAccountsDropdown(false);
  if (document.getElementById('hos_delete_table_container') && document.getElementById('hos_delete_table_container').style.display !== 'none') {
    loadDeletePatientsTable();
  }
}

// เรียก Live Preview 0.2s
function loadHosPreview() {
  if (isPullingInProgress) return;

  const isMonth = document.getElementById('hos_mode_month').checked;
  const monthVal = document.getElementById('hos_month_input').value.trim();
  const dateStart = document.getElementById('hos_date_start').value;
  const dateEnd = document.getElementById('hos_date_end').value;
  
  const chkOpd = document.getElementById('chk_hos_opd').checked;
  const chkIpd = document.getElementById('chk_hos_ipd').checked;

  if (!chkOpd && !chkIpd) {
    Swal.fire({
      icon: 'warning',
      title: 'กรุณาเลือกประเภทผู้ป่วย',
      text: 'ต้องเลือกอย่างน้อย 1 ประเภท (OPD หรือ IPD)'
    });
    return;
  }

  let patientType = 'both';
  if (chkOpd && !chkIpd) patientType = 'opd';
  if (!chkOpd && chkIpd) patientType = 'ipd';

  let postData = {
    action: 'preview_summary',
    mode: isMonth ? 'month' : 'range',
    patient_type: patientType
  };

  if (isMonth) {
    if (!monthVal) {
      Swal.fire({ icon: 'warning', title: 'กรุณาระบุเดือน', text: 'ตัวอย่างเช่น 8-2026' });
      return;
    }
    postData.month = monthVal;
  } else {
    if (!dateStart || !dateEnd) {
      Swal.fire({ icon: 'warning', title: 'กรุณาเลือกช่วงวันที่', text: 'ต้องระบุทั้งวันที่เริ่มต้นและสิ้นสุด' });
      return;
    }
    postData.date_start = dateStart;
    postData.date_end = dateEnd;
  }

  // แสดง Loading และเคลียร์ผลเดิม/Alert ทันที
  clearHosPreview();
  document.getElementById('hosLoadingBox').style.display = 'block';
  document.getElementById('btnPreviewHos').disabled = true;

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: postData,
    dataType: 'json',
    success: function(res) {
      document.getElementById('hosLoadingBox').style.display = 'none';
      document.getElementById('btnPreviewHos').disabled = false;

      if (res.status === 'success') {
        hosPreviewData = res;
        hosDebtorAccounts = res.debtor_accounts || [];
        hosOpdAccounts = res.opd_accounts || [];
        hosIpdAccounts = res.ipd_accounts || [];
        hosCustomMappings = {};
        renderHosPreviewUI(res);
      } else {
        Swal.fire({
          icon: 'error',
          title: 'ไม่สามารถดึงข้อมูลสรุปได้',
          text: res.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อ HOSxP'
        });
      }
    },
    error: function(xhr, status, err) {
      document.getElementById('hosLoadingBox').style.display = 'none';
      document.getElementById('btnPreviewHos').disabled = false;
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาดในการเรียก API',
        text: xhr.responseText || err
      });
    }
  });
}

// เรนเดอร์ UI Preview และตารางสิทธิ
function renderHosPreviewUI(data) {
  const sum = data.summary;
  
  // การ์ด OPD
  document.getElementById('badge_hos_opd_cases').textContent = Number(sum.opd_cases).toLocaleString() + ' เคส';
  document.getElementById('val_hos_opd_debit').textContent = Number(sum.opd_debit).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ฿';
  document.getElementById('sub_hos_opd_income').innerHTML = `<i class='bx bx-receipt text-secondary me-1'></i>ค่าใช้จ่าย: ` + Number(sum.opd_income).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿';

  // การ์ด IPD
  document.getElementById('badge_hos_ipd_cases').textContent = Number(sum.ipd_cases).toLocaleString() + ' เคส';
  document.getElementById('val_hos_ipd_debit').textContent = Number(sum.ipd_debit).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ฿';
  document.getElementById('sub_hos_ipd_income').innerHTML = `<i class='bx bx-receipt text-secondary me-1'></i>ค่าใช้จ่าย: ` + Number(sum.ipd_income).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿';

  // การ์ด รวมทั้งหมด
  document.getElementById('badge_hos_total_cases').textContent = Number(sum.total_cases).toLocaleString() + ' เคส';
  document.getElementById('val_hos_total_debit').textContent = Number(sum.total_debit).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ฿';
  document.getElementById('sub_hos_total_income').innerHTML = `<i class='bx bx-calculator text-secondary me-1'></i>ค่าใช้จ่ายรวม: ` + Number(sum.total_income).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿';
  document.getElementById('hos_exec_badge').textContent = '⚡ ' + data.execution_time_sec + 's';

  // ตรวจสอบสถานะการล็อกความปลอดภัยทางการเงิน
  const alertBox = document.getElementById('hos_locked_alert_box');
  const alertText = document.getElementById('hos_locked_alert_text');
  let totalLockedRights = 0;
  let totalBilledCases = sum.edhs_total_billed || 0;

  data.rights.forEach(r => {
    if (r.is_locked) totalLockedRights++;
  });

  if (alertBox) {
    if (totalLockedRights > 0 || totalBilledCases > 0 || sum.has_locked_rights) {
      alertBox.classList.add('d-flex');
      alertBox.style.setProperty('display', 'flex', 'important');
      if (alertText) {
        const countText = totalBilledCases > 0 ? ` (${Number(totalBilledCases).toLocaleString()} รายการ)` : '';
        alertText.innerHTML = `ตรวจพบ <strong>${totalLockedRights} สิทธิ</strong> ที่มีรายการ <strong>ออกใบเสร็จรับเงิน${countText}</strong> หรือ <strong>ยืนยันตั้งลูกหนี้แล้ว</strong> ในระบบ eDHS ระบบได้ทำการล็อกสิทธิเหล่านี้ไว้ไม่ให้เลือกนำเข้า เพื่อป้องกันการบันทึกทับหรือทำให้ยอดทางบัญชีเสียหาย 100%`;
      }
    } else {
      alertBox.classList.remove('d-flex');
      alertBox.style.setProperty('display', 'none', 'important');
    }
  }

  // นับจำนวนสิทธิแยก OPD / IPD / ยังไม่ผูกผัง สำหรับ Badge บนแท็บ
  let countOpd = 0;
  let countIpd = 0;
  let countUnmapped = 0;
  data.rights.forEach(r => {
    if (r.type === 'OPD') countOpd++;
    if (r.type === 'IPD') countIpd++;
    const isUn = r.is_unmapped || !r.accountcode || r.accountcode === '-' || r.accountname === 'ไม่ได้ผูกผังบัญชี';
    if (isUn) countUnmapped++;
  });
  const bAll = document.getElementById('tab_badge_all');
  const bOpd = document.getElementById('tab_badge_opd');
  const bIpd = document.getElementById('tab_badge_ipd');
  const bUnmapped = document.getElementById('tab_badge_unmapped');
  if (bAll) bAll.textContent = data.rights.length;
  if (bOpd) bOpd.textContent = countOpd;
  if (bIpd) bIpd.textContent = countIpd;
  if (bUnmapped) {
    bUnmapped.textContent = countUnmapped;
    if (countUnmapped > 0) {
      bUnmapped.className = 'badge bg-warning text-dark border border-warning-subtle rounded-pill ms-1';
    } else {
      bUnmapped.className = 'badge bg-secondary-subtle text-secondary rounded-pill ms-1';
    }
  }

  // สร้างแถวในตารางสิทธิ
  const tbody = document.getElementById('tbodyHosRights');
  let rowsHtml = '';

  data.rights.forEach((r, idx) => {
    const isOpd = r.type === 'OPD';
    const typeBadge = isOpd 
      ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">OPD</span>'
      : '<span class="badge bg-success-subtle text-success border border-success-subtle">IPD</span>';

    const isUnmapped = r.is_unmapped || !r.accountcode || r.accountcode === '-' || r.accountname === 'ไม่ได้ผูกผังบัญชี';
    
    // บันทึก custom mapping ถ้ามีกำหนดไว้เดิม
    if (r.accountcode && r.is_custom) {
      hosCustomMappings[`${r.type}:${r.pttype}`] = r.accountcode;
    }

    let accCodeHtml = '';
    let accNameHtml = '';

    if (isUnmapped) {
      // สำหรับสิทธิที่ยังไม่ได้ผูกผังบัญชี ให้แสดง Dropdown ให้ผู้ใช้เลือกจาก tb_code ได้ทันที
      const optHtml = buildHosDebtorAccountOptions(r.type, r.accountcode);
      accCodeHtml = `<span class="badge-acc" id="badge_acc_${r.type}_${r.pttype}">${r.accountcode || '-'}</span>`;
      accNameHtml = `
        <div class="d-flex align-items-center gap-1">
          <select class="form-select form-select-sm border-warning hos-custom-acc-select" 
                  id="select_acc_${r.type}_${r.pttype}"
                  data-type="${r.type}" 
                  data-pttype="${r.pttype}"
                  onchange="handleHosAccountSelect(this, '${r.type}', '${r.pttype}')">
            ${optHtml}
          </select>
          <span id="status_save_${r.type}_${r.pttype}"></span>
        </div>
      `;
    } else {
      const customBadge = r.is_custom ? `<span class="badge-custom-mapped ms-1"><i class='bx bx-check'></i> กำหนดเอง</span>` : '';
      accCodeHtml = `<span class="badge-acc">${r.accountcode || '-'}</span>${customBadge}`;
      accNameHtml = `<span class="text-dark small">${r.accountname || '-'}</span>`;
    }

    // สถานะความปลอดภัยทางการเงิน: ตรวจสอบการล็อก หรือมีลูกหนี้เดิม
    let chkHtml = '';
    let statusBadge = '';
    let rowClass = '';

    if (r.is_locked) {
      // ล็อกถาวร: มีใบเสร็จ หรือยืนยันตั้งลูกหนี้แล้ว
      chkHtml = `<input type="checkbox" class="form-check-input hos-right-chk" value="${r.type}:${r.pttype}" data-cases="${r.cases}" data-debit="${r.debit}" disabled title="${r.lock_reason || 'ห้ามนำเข้าซ้ำ'}">`;
      statusBadge = `<span class="badge bg-danger text-white ms-1" title="${r.lock_reason}"><i class='bx bx-lock-alt'></i> ${r.lock_reason || 'ห้ามนำเข้าซ้ำ'}</span>`;
      rowClass = 'table-danger-subtle opacity-75';
    } else if (r.is_already_set) {
      // มีข้อมูลลูกหนี้ในระบบแล้ว แต่ยังไม่มีใบเสร็จ: ให้เลือกได้ แต่ไม่ติ๊กเป็นค่าเริ่มต้น
      chkHtml = `<input type="checkbox" class="form-check-input hos-right-chk" value="${r.type}:${r.pttype}" data-cases="${r.cases}" data-debit="${r.debit}" onchange="updateHosSelectedSummary()">`;
      statusBadge = `<span class="badge bg-warning-subtle text-dark border border-warning ms-1"><i class='bx bx-info-circle'></i> มีลูกหนี้เดิม ${Number(r.edhs_cases).toLocaleString()} เคส</span>`;
      rowClass = isUnmapped ? 'hos-row-unmapped' : '';
    } else {
      // ข้อมูลใหม่ปกติ
      chkHtml = `<input type="checkbox" class="form-check-input hos-right-chk" value="${r.type}:${r.pttype}" data-cases="${r.cases}" data-debit="${r.debit}" checked onchange="updateHosSelectedSummary()">`;
      rowClass = isUnmapped ? 'hos-row-unmapped' : '';
    }

    // ตรวจสอบว่าสิทธินี้มีการติ๊กยกเว้นรายคนค้างอยู่หรือไม่ เพื่อเรนเดอร์ Badge และยอดสุทธิ
    const rKey = `${r.type}:${r.pttype}`;
    const exMap = (hosExcludedPatients && hosExcludedPatients[rKey]) ? hosExcludedPatients[rKey] : {};
    const cntEx = Object.keys(exMap).length;
    const origCases = parseInt(r.cases || 0);
    const netCases = Math.max(0, origCases - cntEx);
    const exBadgeStyle = cntEx > 0 ? 'inline-flex' : 'none';
    const exBadgeContent = cntEx > 0 ? `<i class='bx bx-user-x me-0.5'></i>ยกเว้น ${cntEx.toLocaleString()} ราย` : '';
    const caseTextHtml = cntEx > 0 
      ? `${netCases.toLocaleString()} เคส <small class="text-warning fw-normal" style="font-size: 10.5px;">(-${cntEx})</small>`
      : `${origCases.toLocaleString()} เคส`;

    rowsHtml += `
      <tr class="hos-right-row ${rowClass}" 
          id="row_${r.type}_${r.pttype}" 
          data-type="${r.type}"
          data-pttype="${r.pttype}"
          data-pttypename="${r.pttypename}"
          data-accountcode="${r.accountcode || ''}"
          data-accountname="${r.accountname || ''}"
          data-unmapped="${isUnmapped ? '1' : '0'}"
          data-initially-unmapped="${isUnmapped ? '1' : '0'}"
          data-cases="${r.cases}"
          data-income="${r.income}"
          data-debit="${r.debit}"
          data-search="${r.pttype} ${r.pttypename} ${r.accountcode} ${r.accountname} ${r.type}">
        <td class="text-center">
          ${chkHtml}
        </td>
        <td class="text-center">${typeBadge}</td>
        <td class="text-center font-monospace fw-bold text-dark">${r.pttype}</td>
        <td>
          <div class="d-flex align-items-center flex-wrap gap-1">
            <span class="fw-semibold text-dark hos-clickable-pttypename" role="button" onclick="openHosPatientPreviewModal('${r.type}', '${r.pttype}')" title="คลิกดูรายชื่อผู้ป่วยรายคน">${r.pttypename}</span>
            ${statusBadge}
            <span class="badge bg-warning text-dark border ms-1 hos-badge-excluded" id="badge_ex_${r.type}_${r.pttype}" style="display: ${exBadgeStyle};">${exBadgeContent}</span>
          </div>
          <small class="text-muted">${r.pttype_eclaim_name || '-'}</small>
        </td>
        <td>
          ${accCodeHtml}
        </td>
        <td>
          ${accNameHtml}
        </td>
        <td class="text-end">
          <button type="button" 
                  class="btn btn-sm ${isOpd ? 'btn-outline-primary' : 'btn-outline-success'} py-0 px-2 rounded-pill fw-bold hos-btn-preview-pts shadow-none" 
                  id="btn_pts_${r.type}_${r.pttype}"
                  onclick="openHosPatientPreviewModal('${r.type}', '${r.pttype}')"
                  title="คลิกเพื่อดูรายละเอียดผู้ป่วยรายคน (${Number(r.cases).toLocaleString()} ราย)">
            <i class='bx bx-user me-1'></i><span class="hos-case-text">${caseTextHtml}</span>
          </button>
        </td>
        <td class="text-end text-muted">${Number(r.income).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
        <td class="text-end fw-bold ${isOpd ? 'text-primary' : 'text-success'}">${Number(r.debit).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
      </tr>
    `;
  });

  // เพิ่มแถว Empty State สำหรับแท็บยังไม่ผูกผัง
  rowsHtml += `
    <tr id="hos_unmapped_empty_row" style="display: none;">
      <td colspan="9" class="text-center py-5 bg-white">
        <div class="text-success">
          <i class='bx bx-check-circle fs-1'></i>
          <h6 class="fw-bold mt-2 text-dark">สิทธิการรักษาทั้งหมดผูกผังบัญชีครบถ้วนแล้ว</h6>
          <p class="text-muted small m-0">ไม่พบสิทธิการรักษาที่ค้างการกำหนดผังบัญชีในงวดนี้</p>
        </div>
      </td>
    </tr>
  `;

  tbody.innerHTML = rowsHtml;
  applyHosTableFilter();

  // แสดง Container และปุ่มเริ่มดึง
  document.getElementById('hosPreviewContainer').style.display = 'block';
  document.getElementById('btnStartPull').style.display = 'inline-block';
}

// อัปเดตตัวเลขสรุปการเลือกสิทธิ (คำนวณหักรายการที่ผู้ใช้ยกเว้นรายคนแบบ Real-time)
function updateHosSelectedSummary() {
  const allChks = document.querySelectorAll('.hos-right-chk');
  const chks = document.querySelectorAll('.hos-right-chk:checked');
  let totalCases = 0;
  let totalDebit = 0;
  let totalExcluded = 0;

  chks.forEach(c => {
    let rCases = parseInt(c.dataset.cases || 0);
    let rDebit = parseFloat(c.dataset.debit || 0);

    const rightKey = c.value; // e.g. 'OPD:11'
    if (hosExcludedPatients && hosExcludedPatients[rightKey]) {
      const exMap = hosExcludedPatients[rightKey];
      const exKeys = Object.keys(exMap);
      const exCount = exKeys.length;
      totalExcluded += exCount;
      rCases = Math.max(0, rCases - exCount);
      exKeys.forEach(k => {
        rDebit -= parseFloat(exMap[k].debit || 0);
      });
    }

    totalCases += rCases;
    totalDebit += Math.max(0, rDebit);
  });

  const summaryEl = document.getElementById('hos_selected_summary');
  if (summaryEl) {
    let exText = totalExcluded > 0 ? ` <span class="badge bg-warning text-dark border ms-1"><i class='bx bx-user-x'></i> ยกเว้น ${totalExcluded.toLocaleString()} ราย</span>` : '';
    summaryEl.innerHTML = 
      `เลือกแล้ว: ${chks.length} / ${allChks.length} สิทธิ (${totalCases.toLocaleString()} เคส, ${totalDebit.toLocaleString(undefined, {minimumFractionDigits: 2})} ฿)${exText}`;
  }
  
  // ปรับสถานะปุ่มยืนยัน
  const btnStart = document.getElementById('btnStartPull');
  if (btnStart) {
    btnStart.disabled = (chks.length === 0 || totalCases === 0);
  }
}

// อัปเดตการแสดงผลในแถวสิทธิของตารางหลักเมื่อมีการเลือก/ยกเว้นรายคน
function updateHosRightRowDisplay(type, pttype) {
  const rightKey = `${type}:${pttype}`;
  const exMap = (hosExcludedPatients && hosExcludedPatients[rightKey]) ? hosExcludedPatients[rightKey] : {};
  const exKeys = Object.keys(exMap);
  const cntEx = exKeys.length;

  const badgeEl = document.getElementById(`badge_ex_${type}_${pttype}`);
  const btnEl = document.getElementById(`btn_pts_${type}_${pttype}`);
  const rowEl = document.getElementById(`row_${type}_${pttype}`);

  if (rowEl) {
    const origCases = parseInt(rowEl.dataset.cases || 0);
    const netCases = Math.max(0, origCases - cntEx);

    if (badgeEl) {
      if (cntEx > 0) {
        badgeEl.innerHTML = `<i class='bx bx-user-x me-0.5'></i>ยกเว้น ${cntEx.toLocaleString()} ราย`;
        badgeEl.style.display = 'inline-flex';
      } else {
        badgeEl.style.display = 'none';
      }
    }

    if (btnEl) {
      const caseSpan = btnEl.querySelector('.hos-case-text');
      if (caseSpan) {
        if (cntEx > 0) {
          caseSpan.innerHTML = `${netCases.toLocaleString()} เคส <small class="text-warning fw-normal" style="font-size: 10.5px;">(-${cntEx})</small>`;
        } else {
          caseSpan.textContent = `${origCases.toLocaleString()} เคส`;
        }
      }
    }
  }
}

function toggleAllHosHeader(master) {
  const chks = document.querySelectorAll('.hos-right-chk:not(:disabled)');
  chks.forEach(c => {
    const tr = c.closest('tr');
    if (tr && tr.style.display !== 'none') {
      c.checked = master.checked;
    }
  });
  updateHosSelectedSummary();
}

function setAllHosCheckboxes(status) {
  const chks = document.querySelectorAll('.hos-right-chk:not(:disabled)');
  chks.forEach(c => {
    const tr = c.closest('tr');
    if (tr && tr.style.display !== 'none') {
      c.checked = status;
    }
  });
  const master = document.getElementById('chk_select_all_header');
  if (master) master.checked = status;
  updateHosSelectedSummary();
}

// สร้างตัวเลือก Dropdown ผังบัญชีลูกหนี้จาก tb_code
function buildHosDebtorAccountOptions(patientType, currentSelectedCode) {
  const isOpd = (patientType === 'OPD');
  const primaryList = isOpd ? hosOpdAccounts : hosIpdAccounts;
  const primaryCodes = new Set(primaryList.map(a => a.code));
  const otherList = (hosDebtorAccounts.length > 0 ? hosDebtorAccounts : (isOpd ? hosIpdAccounts : hosOpdAccounts))
                    .filter(a => !primaryCodes.has(a.code));

  let optHtml = `<option value="" class="text-danger">⚠️ กรุณาเลือกผังบัญชี (${patientType})...</option>`;
  
  // 1. หมวดผังลูกหนี้แนะนำสำหรับประเภทผู้ป่วยนี้
  if (primaryList.length > 0) {
    optHtml += `<optgroup label="-- ผังลูกหนี้แนะนำ (${patientType}) --">`;
    primaryList.forEach(acc => {
      const isSel = (currentSelectedCode && currentSelectedCode === acc.code) ? 'selected' : '';
      optHtml += `<option value="${acc.code}" ${isSel}>${acc.code} - ${acc.name}</option>`;
    });
    optHtml += `</optgroup>`;
  }
  
  // 2. หมวดผังลูกหนี้อื่นๆ ทั้งหมดใน tb_code
  if (otherList.length > 0) {
    optHtml += `<optgroup label="-- ผังลูกหนี้อื่นๆ ใน tb_code --">`;
    otherList.forEach(acc => {
      const isSel = (currentSelectedCode && currentSelectedCode === acc.code) ? 'selected' : '';
      optHtml += `<option value="${acc.code}" ${isSel}>${acc.code} - ${acc.name}</option>`;
    });
    optHtml += `</optgroup>`;
  }
  
  return optHtml;
}

// จัดการเมื่อผู้ใช้เลือกผังบัญชีด้วยตนเอง
function handleHosAccountSelect(selectEl, type, pttype) {
  const chosenCode = selectEl.value;
  const key = `${type}:${pttype}`;
  const badgeEl = document.getElementById(`badge_acc_${type}_${pttype}`);
  const rowEl = document.getElementById(`row_${type}_${pttype}`);
  const statusEl = document.getElementById(`status_save_${type}_${pttype}`);

  if (chosenCode) {
    hosCustomMappings[key] = chosenCode;
    if (badgeEl) {
      badgeEl.textContent = chosenCode;
      badgeEl.className = 'badge-acc bg-primary text-white border-primary';
    }
    selectEl.classList.remove('border-warning');
    selectEl.classList.add('border-success');
    if (rowEl) {
      rowEl.classList.remove('hos-row-unmapped');
      rowEl.dataset.accountcode = chosenCode;
      rowEl.dataset.unmapped = '0';
    }
    if (statusEl) {
      statusEl.innerHTML = `<span class="spinner-border spinner-border-sm text-primary" role="status"></span>`;
    }

    // บันทึกการจับคู่ลง config.json ทันทีผ่าน AJAX
    $.ajax({
      url: 'apihos/api_direct_debtor_pull.php',
      type: 'POST',
      data: {
        action: 'save_pttype_mapping',
        type: type,
        pttype: pttype,
        accountcode: chosenCode
      },
      dataType: 'json',
      success: function(res) {
        if (statusEl) {
          statusEl.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size: 11px;" title="บันทึกการจับคู่ลงระบบเรียบร้อย"><i class='bx bx-check'></i> บันทึกแล้ว</span>`;
        }
        if (rowEl && res.data && res.data.accountname) {
          rowEl.dataset.accountname = res.data.accountname;
        }
      },
      error: function() {
        if (statusEl) {
          statusEl.innerHTML = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1" style="font-size: 11px;"><i class='bx bx-x'></i> บันทึกไม่สำเร็จ</span>`;
        }
      }
    });

  } else {
    delete hosCustomMappings[key];
    if (badgeEl) {
      badgeEl.textContent = '-';
      badgeEl.className = 'badge-acc';
    }
    selectEl.classList.remove('border-success');
    selectEl.classList.add('border-warning');
    if (rowEl) {
      rowEl.classList.add('hos-row-unmapped');
      rowEl.dataset.accountcode = '';
      rowEl.dataset.unmapped = '1';
    }
    if (statusEl) {
      statusEl.innerHTML = '';
    }

    // ยกเลิกการจับคู่ใน config.json
    $.ajax({
      url: 'apihos/api_direct_debtor_pull.php',
      type: 'POST',
      data: {
        action: 'save_pttype_mapping',
        type: type,
        pttype: pttype,
        accountcode: ''
      },
      dataType: 'json'
    });
  }

  // คำนวณจำนวนสิทธิที่ยังไม่ได้ผูกผังคงเหลือ
  let remainingUnmapped = 0;
  document.querySelectorAll('.hos-right-row').forEach(tr => {
    if (tr.dataset.unmapped === '1') remainingUnmapped++;
  });
  const bUnmapped = document.getElementById('tab_badge_unmapped');
  if (bUnmapped) {
    bUnmapped.textContent = remainingUnmapped;
    if (remainingUnmapped > 0) {
      bUnmapped.className = 'badge bg-warning text-dark border border-warning-subtle rounded-pill ms-1';
    } else {
      bUnmapped.className = 'badge bg-secondary-subtle text-secondary rounded-pill ms-1';
    }
  }

  updateHosSelectedSummary();
}

// เรียงลำดับคอลัมน์ในตาราง
function sortHosTable(column) {
  const tbody = document.getElementById('tbodyHosRights');
  if (!tbody) return;

  const rows = Array.from(tbody.querySelectorAll('.hos-right-row'));
  if (rows.length === 0) return;

  // สลับทิศทางการเรียง
  if (hosSortColumn === column) {
    hosSortDirection = (hosSortDirection === 'asc') ? 'desc' : 'asc';
  } else {
    hosSortColumn = column;
    hosSortDirection = ['cases', 'income', 'debit'].includes(column) ? 'desc' : 'asc';
  }

  // อัปเดตไอคอนบนหัวตาราง
  document.querySelectorAll('#tblHosRights thead th.sortable').forEach(th => {
    th.classList.remove('sorted-asc', 'sorted-desc');
    const icon = th.querySelector('.sort-icon');
    if (icon) icon.className = 'bx bx-sort-alt-2 sort-icon';
  });

  const activeTh = document.querySelector(`#tblHosRights thead th[data-col="${column}"]`);
  if (activeTh) {
    activeTh.classList.add(hosSortDirection === 'asc' ? 'sorted-asc' : 'sorted-desc');
    const icon = activeTh.querySelector('.sort-icon');
    if (icon) {
      icon.className = `bx ${hosSortDirection === 'asc' ? 'bx-sort-up' : 'bx-sort-down'} sort-icon`;
    }
  }

  // ดำเนินการเรียงลำดับแถว
  rows.sort((a, b) => {
    let valA = a.dataset[column] || '';
    let valB = b.dataset[column] || '';

    if (['cases', 'income', 'debit'].includes(column)) {
      const numA = parseFloat(valA) || 0;
      const numB = parseFloat(valB) || 0;
      return hosSortDirection === 'asc' ? numA - numB : numB - numA;
    }

    if (column === 'pttype') {
      const numA = parseInt(valA, 10);
      const numB = parseInt(valB, 10);
      if (!isNaN(numA) && !isNaN(numB)) {
        return hosSortDirection === 'asc' ? numA - numB : numB - numA;
      }
    }

    const strA = String(valA);
    const strB = String(valB);
    const cmp = strA.localeCompare(strB, 'th', { sensitivity: 'base', numeric: true });
    return hosSortDirection === 'asc' ? cmp : -cmp;
  });

  // นำแถวที่เรียงแล้วกลับเข้า tbody
  rows.forEach(r => tbody.appendChild(r));
}

// กรองประเภทสิทธิ OPD / IPD / ยังไม่ผูกผัง (unmapped)
function filterHosType(type) {
  hosCurrentTypeTab = type;

  // อัปเดตสถานะปุ่มแท็บ
  document.querySelectorAll('#hosTypeFilterTabs .nav-link').forEach(btn => {
    btn.classList.remove('active', 'tab-opd', 'tab-ipd', 'tab-unmapped');
  });

  const activeBtn = document.getElementById(`tab_btn_${type.toLowerCase()}`);
  if (activeBtn) {
    activeBtn.classList.add('active');
    if (type === 'OPD') activeBtn.classList.add('tab-opd');
    if (type === 'IPD') activeBtn.classList.add('tab-ipd');
    if (type === 'unmapped') activeBtn.classList.add('tab-unmapped');
  }

  // แสดง/ซ่อนกล่องข้อความแนะนำเมื่ออยู่ในแท็บยังไม่ผูกผัง
  const unmappedNotice = document.getElementById('hos_unmapped_notice_box');
  if (unmappedNotice) {
    unmappedNotice.style.display = (type === 'unmapped') ? 'flex' : 'none';
  }

  applyHosTableFilter();
}

function applyHosTableFilter() {
  const term = (document.getElementById('hos_table_search')?.value || '').toLowerCase().trim();
  const rows = document.querySelectorAll('.hos-right-row');
  let visibleCount = 0;

  rows.forEach(r => {
    const rowType = r.dataset.type || '';
    const isUnmapped = (r.dataset.unmapped === '1' || r.dataset.initiallyUnmapped === '1');
    const text = (r.dataset.search || '').toLowerCase();

    let matchesType = false;
    if (hosCurrentTypeTab === 'all') {
      matchesType = true;
    } else if (hosCurrentTypeTab === 'OPD') {
      matchesType = (rowType === 'OPD');
    } else if (hosCurrentTypeTab === 'IPD') {
      matchesType = (rowType === 'IPD');
    } else if (hosCurrentTypeTab === 'unmapped') {
      matchesType = isUnmapped;
    }

    const matchesSearch = (!term || text.includes(term));

    if (matchesType && matchesSearch) {
      r.style.display = '';
      visibleCount++;
    } else {
      r.style.display = 'none';
    }
  });

  // แสดง Empty State เมื่อแท็บยังไม่ผูกผังไม่มีข้อมูลค้าง
  const emptyRow = document.getElementById('hos_unmapped_empty_row');
  if (emptyRow) {
    if (hosCurrentTypeTab === 'unmapped' && visibleCount === 0) {
      emptyRow.style.display = '';
    } else {
      emptyRow.style.display = 'none';
    }
  }

  updateHosSelectedSummary();
}

// ค้นหาในตาราง
function filterHosTable() {
  applyHosTableFilter();
}

// ====================================================================================
// ตัวช่วยแสดงแจ้งเตือน / ยืนยัน รองรับทั้ง SweetAlert2 และ Native Fallback (ปลอดภัย 100%)
// ====================================================================================
async function hosSafeNotify(options) {
  if (typeof Swal !== 'undefined' && Swal.fire) {
    try {
      return await Swal.fire(options);
    } catch (e) {
      console.warn('Swal.fire failed, falling back to native:', e);
    }
  }
  const isConfirm = Boolean(options.showCancelButton || options.icon === 'question');
  const rawTitle = options.title ? `${options.title}\n\n` : '';
  const bodyText = options.text || (options.html ? options.html.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim() : '');
  const fullText = (rawTitle + bodyText).trim();
  if (isConfirm) {
    const ok = window.confirm(fullText);
    return { isConfirmed: ok, isDenied: !ok, isDismissed: !ok };
  } else {
    window.alert(fullText);
    return { isConfirmed: true };
  }
}

// ====================================================================================
// เริ่มกระบวนการดึงข้อมูลแบบ Batch / Chunk Loop
// ====================================================================================
async function startHosBatchPull() {
  if (isPullingInProgress) {
    await hosSafeNotify({
      icon: 'info',
      title: 'กำลังนำเข้าข้อมูล',
      text: 'ระบบกำลังดำเนินการดึงข้อมูลอยู่แล้ว กรุณารอสักครู่...'
    });
    return;
  }

  if (!hosPreviewData) {
    await hosSafeNotify({
      icon: 'warning',
      title: 'ยังไม่ได้ตรวจสอบยอด',
      text: 'กรุณากดปุ่ม "ตรวจสอบยอด" เพื่อโหลดรายการสิทธิก่อนทำการนำเข้าข้อมูล'
    });
    return;
  }

  try {
    const checkedBoxes = document.querySelectorAll('.hos-right-chk:checked');
    if (checkedBoxes.length === 0) {
      await hosSafeNotify({ icon: 'warning', title: 'ยังไม่ได้เลือกสิทธิ', text: 'กรุณาเลือกสิทธิที่ต้องการนำเข้าอย่างน้อย 1 สิทธิ' });
      return;
    }

    // แยกสิทธิที่เลือกระหว่าง OPD และ IPD
    const selectedOpdRights = [];
    const selectedIpdRights = [];
    let totalCasesToPull = 0;

    checkedBoxes.forEach(c => {
      const val = c.value;
      totalCasesToPull += parseInt(c.dataset.cases || 0);
      if (val.startsWith('OPD:')) {
        selectedOpdRights.push(val.replace('OPD:', ''));
      } else if (val.startsWith('IPD:')) {
        selectedIpdRights.push(val.replace('IPD:', ''));
      }
    });

    // ตรวจสอบความปลอดภัยทางการเงิน: ห้ามมีสิทธิที่ถูกล็อกหลุดเข้ามา
    for (const c of checkedBoxes) {
      const val = c.value;
      const [ptType, ptCode] = val.split(':');
      const row = hosPreviewData.rights.find(r => r.type === ptType && r.pttype === ptCode);
      if (row && row.is_locked) {
        await hosSafeNotify({
          icon: 'error',
          title: 'พบสิทธิที่ถูกล็อกทางการเงิน',
          text: `สิทธิ [${ptType}] ${row.pttype} - ${row.pttypename} ถูกล็อก: ${row.lock_reason} (ห้ามนำเข้าซ้ำเด็ดขาด)`
        });
        return;
      }
    }

    // ตรวจสอบว่ามีสิทธิที่ยังไม่ได้เลือกผังบัญชีหรือไม่
    const unmappedWithoutSelection = [];
    checkedBoxes.forEach(c => {
      const val = c.value;
      const [ptType, ptCode] = val.split(':');
      const row = hosPreviewData.rights.find(r => r.type === ptType && r.pttype === ptCode);
      if (row && (row.is_unmapped || !row.accountcode || row.accountcode === '-')) {
        if (!hosCustomMappings[val] && !hosCustomMappings[ptCode]) {
          unmappedWithoutSelection.push(`[${ptType}] ${row.pttype} - ${row.pttypename}`);
        }
      }
    });

    if (unmappedWithoutSelection.length > 0) {
      const warnHtml = `
        <div class="text-start">
          <p class="text-warning fw-bold mb-2">⚠️ มี ${unmappedWithoutSelection.length} สิทธิที่ยังไม่ได้เลือกผังบัญชี:</p>
          <ul class="small text-muted mb-3" style="max-height: 150px; overflow-y: auto;">
            ${unmappedWithoutSelection.map(s => `<li>${s}</li>`).join('')}
          </ul>
          <p class="small mb-0">ท่านต้องการกลับไปเลือกผังบัญชีก่อน หรือยืนยันดึงต่อโดยไม่ระบุผังบัญชี?</p>
        </div>
      `;
      const warnRes = await hosSafeNotify({
        icon: 'warning',
        title: 'พบสิทธิที่ยังไม่ได้ผูกผังบัญชี',
        html: warnHtml,
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'ดำเนินการต่อโดยไม่ระบุผัง',
        cancelButtonText: 'กลับไปเลือกผังบัญชี'
      });
      if (!warnRes.isConfirmed) {
        return;
      }
    }

    // คำนวณยอดเคสที่จะดึงจริง (หักรายการที่ผู้ใช้ยกเว้นออก)
    let actualCasesToPull = totalCasesToPull;
    let totalExcludedAll = 0;
    selectedOpdRights.forEach(pcode => {
      const rk = `OPD:${pcode}`;
      if (hosExcludedPatients[rk]) {
        const exC = Object.keys(hosExcludedPatients[rk]).length;
        totalExcludedAll += exC;
        actualCasesToPull -= exC;
      }
    });
    selectedIpdRights.forEach(pcode => {
      const rk = `IPD:${pcode}`;
      if (hosExcludedPatients[rk]) {
        const exC = Object.keys(hosExcludedPatients[rk]).length;
        totalExcludedAll += exC;
        actualCasesToPull -= exC;
      }
    });

    const confirmRes = await hosSafeNotify({
      title: 'ยืนยันการดึงข้อมูลจาก HOSxP?',
      html: `
        <div class="text-start">
          <p class="mb-2">ระบบจะดึงข้อมูลผู้ป่วยรายตัวและบันทึกลงฐานข้อมูล eDHS:</p>
          <ul class="small text-muted mb-3">
            <li><strong>จำนวนสิทธิที่เลือก:</strong> ${checkedBoxes.length} สิทธิ</li>
            <li><strong>OPD:</strong> ${selectedOpdRights.length} สิทธิ | <strong>IPD:</strong> ${selectedIpdRights.length} สิทธิ</li>
            ${totalExcludedAll > 0 ? `<li class="text-warning"><strong>รายการที่ยกเว้นไม่นำเข้า:</strong> ${totalExcludedAll.toLocaleString()} ราย</li>` : ''}
            <li><strong>เคสสุทธิที่จะนำเข้า:</strong> ~${Math.max(0, actualCasesToPull).toLocaleString()} รายการ</li>
          </ul>
        </div>
      `,
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#10b981',
      cancelButtonColor: '#64748b',
      confirmButtonText: '<i class="bx bx-cloud-download"></i> ยืนยันเริ่มดึงข้อมูล',
      cancelButtonText: 'ยกเลิก'
    });

    if (!confirmRes.isConfirmed) return;

    // เตรียม UI แสดงความคืบหน้า
    isPullingInProgress = true;
    document.getElementById('btnStartPull').disabled = true;
    document.getElementById('btnPreviewHos').disabled = true;
    
    const progressBox = document.getElementById('hosProgressBox');
    const progressBar = document.getElementById('hosProgressBarInner');
    const statusText = document.getElementById('hosProgressStatusText');
    const percentText = document.getElementById('hosProgressPercentText');
    const detailText = document.getElementById('hosProgressDetailText');
    const cntInserted = document.getElementById('cntHosInserted');
    const cntUpdated = document.getElementById('cntHosUpdated');
    const cntSkipped = document.getElementById('cntHosSkipped');

    if (progressBox) {
      progressBox.style.display = 'block';
      progressBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    let totalInserted = 0;
    let totalUpdated = 0;
    let totalSkipped = 0;
    let grandProcessed = 0;
    const batchSize = 500;

    // ----------------------------------------------------
    // 1. ดึงชุดข้อมูล OPD (ถ้ามีสิทธิ OPD ที่เลือก)
    // ----------------------------------------------------
    if (selectedOpdRights.length > 0) {
      let offset = 0;
      let hasMore = true;
      let opdTotalCases = 0;

      // รวบรวม Excluded Keys สำหรับ OPD
      const opdExcludedKeys = [];
      selectedOpdRights.forEach(pcode => {
        const rk = `OPD:${pcode}`;
        if (hosExcludedPatients[rk]) {
          Object.keys(hosExcludedPatients[rk]).forEach(k => opdExcludedKeys.push(k));
        }
      });

      while (hasMore) {
        statusText.textContent = `กำลังดึงข้อมูล OPD จาก HOSxP (Offset: ${offset.toLocaleString()})...`;
        
        const payload = {
          action: 'pull_batch',
          mode: hosPreviewData.params.mode,
          patient_type: 'opd',
          selected_rights: selectedOpdRights,
          custom_mappings: JSON.stringify(hosCustomMappings),
          excluded_keys: JSON.stringify(opdExcludedKeys),
          batch_size: batchSize,
          offset: offset,
          total_cases: opdTotalCases
        };

        if (hosPreviewData.params.mode === 'month') {
          payload.month = hosPreviewData.params.monthtxt;
        } else {
          payload.date_start = hosPreviewData.params.date_start;
          payload.date_end = hosPreviewData.params.date_end;
        }

        const res = await $.ajax({
          url: 'apihos/api_direct_debtor_pull.php',
          type: 'POST',
          data: payload,
          dataType: 'json'
        });

        if (res.status !== 'success') {
          throw new Error(res.message || 'เกิดข้อผิดพลาดในการดึงข้อมูล OPD');
        }

        opdTotalCases = res.total_cases;
        totalInserted += res.batch_inserted;
        totalUpdated += res.batch_updated;
        totalSkipped += (res.batch_skipped || 0);
        grandProcessed += res.rows_processed;

        cntInserted.textContent = totalInserted.toLocaleString();
        cntUpdated.textContent = totalUpdated.toLocaleString();
        if (cntSkipped) cntSkipped.textContent = totalSkipped.toLocaleString();

        const currentPct = totalCasesToPull > 0 ? Math.min(99, Math.round((grandProcessed / totalCasesToPull) * 100)) : 50;
        progressBar.style.width = currentPct + '%';
        percentText.textContent = currentPct + '%';
        detailText.textContent = `ประมวลผลแล้ว ${grandProcessed.toLocaleString()} / ~${totalCasesToPull.toLocaleString()} รายการ`;

        hasMore = res.has_more;
        offset = res.next_offset;
      }
    }

    // ----------------------------------------------------
    // 2. ดึงชุดข้อมูล IPD (ถ้ามีสิทธิ IPD ที่เลือก)
    // ----------------------------------------------------
    if (selectedIpdRights.length > 0) {
      let offset = 0;
      let hasMore = true;
      let ipdTotalCases = 0;

      // รวบรวม Excluded Keys สำหรับ IPD
      const ipdExcludedKeys = [];
      selectedIpdRights.forEach(pcode => {
        const rk = `IPD:${pcode}`;
        if (hosExcludedPatients[rk]) {
          Object.keys(hosExcludedPatients[rk]).forEach(k => ipdExcludedKeys.push(k));
        }
      });

      while (hasMore) {
        statusText.textContent = `กำลังดึงข้อมูล IPD จาก HOSxP (Offset: ${offset.toLocaleString()})...`;

        const payload = {
          action: 'pull_batch',
          mode: hosPreviewData.params.mode,
          patient_type: 'ipd',
          selected_rights: selectedIpdRights,
          custom_mappings: JSON.stringify(hosCustomMappings),
          excluded_keys: JSON.stringify(ipdExcludedKeys),
          batch_size: batchSize,
          offset: offset,
          total_cases: ipdTotalCases
        };

        if (hosPreviewData.params.mode === 'month') {
          payload.month = hosPreviewData.params.monthtxt;
        } else {
          payload.date_start = hosPreviewData.params.date_start;
          payload.date_end = hosPreviewData.params.date_end;
        }

        const res = await $.ajax({
          url: 'apihos/api_direct_debtor_pull.php',
          type: 'POST',
          data: payload,
          dataType: 'json'
        });

        if (res.status !== 'success') {
          throw new Error(res.message || 'เกิดข้อผิดพลาดในการดึงข้อมูล IPD');
        }

        ipdTotalCases = res.total_cases;
        totalInserted += res.batch_inserted;
        totalUpdated += res.batch_updated;
        totalSkipped += (res.batch_skipped || 0);
        grandProcessed += res.rows_processed;

        cntInserted.textContent = totalInserted.toLocaleString();
        cntUpdated.textContent = totalUpdated.toLocaleString();
        if (cntSkipped) cntSkipped.textContent = totalSkipped.toLocaleString();

        const currentPct = totalCasesToPull > 0 ? Math.min(99, Math.round((grandProcessed / totalCasesToPull) * 100)) : 90;
        progressBar.style.width = currentPct + '%';
        percentText.textContent = currentPct + '%';
        detailText.textContent = `ประมวลผลแล้ว ${grandProcessed.toLocaleString()} / ~${totalCasesToPull.toLocaleString()} รายการ`;

        hasMore = res.has_more;
        offset = res.next_offset;
      }
    }

    // เสร็จสิ้นกระบวนการ 100%
    progressBar.style.width = '100%';
    percentText.textContent = '100%';
    statusText.innerHTML = '<span class="text-success"><i class="bx bx-check-circle"></i> นำเข้าข้อมูลเสร็จสมบูรณ์ 100%</span>';

    await Swal.fire({
      icon: 'success',
      title: 'นำเข้าข้อมูลจาก HOSxP สำเร็จ!',
      html: `
        <div class="text-start">
          <p class="mb-2">ประมวลผลบันทึกข้อมูลเรียบร้อยแล้ว:</p>
          <ul class="small mb-0">
            <li><strong>รวมรายการประมวลผล:</strong> ${grandProcessed.toLocaleString()} รายการ</li>
            <li><strong>บันทึกใหม่:</strong> <span class="text-success fw-bold">${totalInserted.toLocaleString()}</span> รายการ</li>
            <li><strong>ข้าม (ตั้งหนี้/มีบิลแล้ว):</strong> <span class="text-warning fw-bold">${totalSkipped.toLocaleString()}</span> รายการ</li>
            <li><strong>อัปเดตข้อมูลเดิม:</strong> ${totalUpdated.toLocaleString()} รายการ</li>
            <li><strong>งวดเดือน:</strong> ${hosPreviewData.params.monthtxt}</li>
          </ul>
        </div>
      `,
      confirmButtonText: 'ตกลง'
    });

    // รีเฟรชหน้านำเข้าลูกหนี้สิทธิเพื่ออัปเดตตารางและกราฟ
    location.reload();

  } catch (err) {
    let errMsg = '';
    if (err && err.responseJSON && err.responseJSON.message) {
      errMsg = err.responseJSON.message;
    } else if (err && err.responseText) {
      try {
        const parsed = JSON.parse(err.responseText);
        errMsg = parsed.message || err.responseText;
      } catch (pe) {
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = err.responseText;
        errMsg = (tempDiv.textContent || tempDiv.innerText || err.responseText).trim();
      }
      if (errMsg.length > 300) errMsg = errMsg.substring(0, 300) + '...';
    } else if (err && err.message) {
      errMsg = err.message;
    } else {
      errMsg = typeof err === 'object' ? JSON.stringify(err) : String(err);
    }

    const statusTextEl = document.getElementById('hosProgressStatusText');
    if (statusTextEl) {
      statusTextEl.innerHTML = `<span class="text-danger"><i class="bx bx-error"></i> เกิดข้อผิดพลาด: ${errMsg}</span>`;
    }
    await hosSafeNotify({
      icon: 'error',
      title: 'เกิดข้อผิดพลาดระหว่างนำเข้า',
      html: `<div class="text-start alert alert-danger mb-0" style="font-size:0.9rem; word-break:break-word;">${errMsg}</div>`
    });
  } finally {
    isPullingInProgress = false;
    const btnStart = document.getElementById('btnStartPull');
    if (btnStart) btnStart.disabled = false;
    const btnPreview = document.getElementById('btnPreviewHos');
    if (btnPreview) btnPreview.disabled = false;
  }
}

// ====================================================================================
// ตัวแปรและฟังก์ชันสำหรับ Tab 2: ลบข้อมูลลูกหนี้ปลอดภัย และเลือกลบรายบุคคล
// ====================================================================================
let currentDeleteAccountsList = { opd: [], ipd: [] };
let currentDeletePatientsList = [];
let isDeleteAccountsLoading = false;

function escapeHosDelQuotes(str) {
  if (!str) return '';
  return String(str)
    .replace(/\\/g, '\\\\')
    .replace(/'/g, "\\'")
    .replace(/"/g, '&quot;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function getDeleteCriteriaParams() {
  const isMonthMode = document.getElementById('hos_delete_mode_month') ? document.getElementById('hos_delete_mode_month').checked : true;
  const mode = isMonthMode ? 'month' : 'range';
  const monthtxt = document.getElementById('hos_delete_month') ? document.getElementById('hos_delete_month').value.trim() : '';
  const dateStart = document.getElementById('hos_delete_date_start') ? document.getElementById('hos_delete_date_start').value.trim() : '';
  const dateEnd = document.getElementById('hos_delete_date_end') ? document.getElementById('hos_delete_date_end').value.trim() : '';
  const patientType = document.getElementById('hos_delete_patient_type') ? document.getElementById('hos_delete_patient_type').value : 'both';
  const accCode = document.getElementById('hos_delete_acc') ? document.getElementById('hos_delete_acc').value.trim() : '';

  return { mode, monthtxt, date_start: dateStart, date_end: dateEnd, patient_type: patientType, accountcode: accCode };
}

function loadDeleteAccountsDropdown(keepSelected) {
  const params = getDeleteCriteriaParams();
  const accSelect = document.getElementById('hos_delete_acc');
  if (!accSelect) return;

  const currentVal = keepSelected ? accSelect.value : '';
  accSelect.disabled = true;

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: {
      action: 'get_delete_accounts',
      mode: params.mode,
      monthtxt: params.monthtxt,
      date_start: params.date_start,
      date_end: params.date_end,
      patient_type: params.patient_type
    },
    dataType: 'json',
    success: function(res) {
      accSelect.disabled = false;
      if (res.status === 'success' && res.data) {
        currentDeleteAccountsList = res.data;
        const totalCases = Number(res.total_cases || 0).toLocaleString();
        const totalAmount = Number(res.total_amount || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        
        let html = '';
        if (Number(res.total_cases || 0) === 0) {
          html = '<option value="">(ไม่พบข้อมูลลูกหนี้ในงวดนี้)</option>';
        } else {
          html = `<option value="">ทั้งหมด (ทุกผังบัญชี - ${totalCases} รายการ, ${totalAmount} ฿)</option>`;
          
          if (res.data.opd && res.data.opd.length > 0) {
            html += '<optgroup label="-- ผังบัญชีผู้ป่วยนอก (OPD) --">';
            res.data.opd.forEach(function(acc) {
              const cnt = Number(acc.cases || 0).toLocaleString();
              const amt = Number(acc.amount || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
              html += `<option value="${acc.code}">${acc.code} - ${acc.name} (${cnt} รายการ, ${amt} ฿)</option>`;
            });
            html += '</optgroup>';
          }

          if (res.data.ipd && res.data.ipd.length > 0) {
            html += '<optgroup label="-- ผังบัญชีผู้ป่วยใน (IPD) --">';
            res.data.ipd.forEach(function(acc) {
              const cnt = Number(acc.cases || 0).toLocaleString();
              const amt = Number(acc.amount || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
              html += `<option value="${acc.code}">${acc.code} - ${acc.name} (${cnt} รายการ, ${amt} ฿)</option>`;
            });
            html += '</optgroup>';
          }
        }
        accSelect.innerHTML = html;

        if (currentVal && accSelect.querySelector(`option[value="${currentVal}"]`)) {
          accSelect.value = currentVal;
        }
      }
    },
    error: function() {
      accSelect.disabled = false;
    }
  });
}

function loadDeletePatientsTable() {
  const params = getDeleteCriteriaParams();
  
  if (params.mode === 'month' && !params.monthtxt) {
    Swal.fire({ icon: 'warning', title: 'กรุณาระบุงวดเดือน', text: 'ตัวอย่างเช่น 8-2026' });
    return;
  }
  if (params.mode === 'range' && (!params.date_start || !params.date_end)) {
    Swal.fire({ icon: 'warning', title: 'กรุณาระบุช่วงวันที่ให้ครบถ้วน', text: 'ตัวอย่างเช่น 01/08/2569 ถึง 31/08/2569' });
    return;
  }

  const container = document.getElementById('hos_delete_table_container');
  const loadingBox = document.getElementById('hos_del_loading_box');
  const tableWrapper = document.getElementById('hos_del_table_wrapper');

  if (container) container.style.display = 'block';
  if (loadingBox) loadingBox.style.display = 'block';
  if (tableWrapper) tableWrapper.style.display = 'none';

  const masterChk = document.getElementById('chkHosDelSelectAll');
  if (masterChk) {
    masterChk.checked = false;
    masterChk.indeterminate = false;
  }
  const delBtn = document.getElementById('btnDeleteSelectedPatients');
  if (delBtn) delBtn.disabled = true;

  const searchKw = (document.getElementById('hos_del_search_input')?.value || '').trim();
  window._hosDelLastServerQuery = searchKw;

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: {
      action: 'preview_delete_patient_list',
      mode: params.mode,
      monthtxt: params.monthtxt,
      date_start: params.date_start,
      date_end: params.date_end,
      patient_type: params.patient_type,
      accountcode: params.accountcode,
      search: searchKw,
      limit: 5000
    },
    dataType: 'json',
    success: function(res) {
      if (loadingBox) loadingBox.style.display = 'none';
      if (tableWrapper) tableWrapper.style.display = 'block';

      if (res.status === 'success' && res.data) {
        currentDeletePatientsList = res.data.patients || [];
        window._hosDelIsLimited = !!(res.data.is_limited);
        
        const totalCases = Number(res.data.total_cases || 0);
        const unbilledCases = Number(res.data.total_unbilled || 0);
        const billedCases = Number(res.data.total_billed || 0);
        const totalAmount = Number(res.data.total_amount || 0);

        const elTotal = document.getElementById('hos_del_total_cases');
        if (elTotal) elTotal.textContent = totalCases.toLocaleString();

        const elUnbilled = document.getElementById('hos_del_unbilled_cases');
        if (elUnbilled) elUnbilled.textContent = unbilledCases.toLocaleString();

        const elBilled = document.getElementById('hos_del_billed_cases');
        if (elBilled) elBilled.textContent = billedCases.toLocaleString();

        const elAmount = document.getElementById('hos_del_total_amount');
        if (elAmount) elAmount.textContent = totalAmount.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const limitNotice = document.getElementById('hos_del_limit_notice');
        if (limitNotice) {
          limitNotice.style.display = (res.data.is_limited) ? 'inline' : 'none';
        }

        filterHosDeletePatientTable();
      } else {
        Swal.fire({
          icon: 'error',
          title: 'โหลดข้อมูลไม่สำเร็จ',
          text: res.message || 'เกิดข้อผิดพลาดในการโหลดรายชื่อผู้ป่วย'
        });
      }
    },
    error: function(xhr, status, err) {
      if (loadingBox) loadingBox.style.display = 'none';
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาดในการติดต่อ API',
        text: xhr.responseText || err
      });
    }
  });
}

function filterHosDeletePatientTable() {
  const tbody = document.getElementById('tbodyHosDeletePatients');
  if (!tbody) return;

  const searchInput = document.getElementById('hos_del_search_input');
  const rawQuery = (searchInput ? searchInput.value : '').trim();
  const query = rawQuery.toLowerCase();

  // หากข้อมูลในงวดนี้เกิน Limit หรือก่อนหน้านี้เป็นการค้นหาฝั่ง Server ให้ยิงค้นหาจากฐานข้อมูลโดยตรงแบบ Debounce
  if ((window._hosDelIsLimited || (window._hosDelLastServerQuery && window._hosDelLastServerQuery !== '')) && rawQuery !== (window._hosDelLastServerQuery || '')) {
    clearTimeout(window._hosDelSearchTimer);
    window._hosDelSearchTimer = setTimeout(function() {
      if (typeof loadDeletePatientsTable === 'function') {
        loadDeletePatientsTable();
      }
    }, 350);
  }

  const filterStatusEl = document.querySelector('input[name="hos_del_filter_status"]:checked');
  const statusFilter = filterStatusEl ? filterStatusEl.value : 'all';

  let renderedCount = 0;
  let html = '';

  currentDeletePatientsList.forEach(function(item) {
    if (statusFilter === 'unbilled' && item.is_billed) return;
    if (statusFilter === 'billed' && !item.is_billed) return;

    if (query) {
      const match = (
        (item.vn_an && item.vn_an.toLowerCase().includes(query)) ||
        (item.hn && item.hn.toLowerCase().includes(query)) ||
        (item.ptname && item.ptname.toLowerCase().includes(query)) ||
        (item.cid && item.cid.toLowerCase().includes(query)) ||
        (item.pttype && item.pttype.toLowerCase().includes(query)) ||
        (item.pttype_name && item.pttype_name.toLowerCase().includes(query)) ||
        (item.account_code && item.account_code.toLowerCase().includes(query)) ||
        (item.account_name && item.account_name.toLowerCase().includes(query)) ||
        (item.patient_type && item.patient_type.toLowerCase().includes(query)) ||
        (item.vstdate_th && item.vstdate_th.toLowerCase().includes(query))
      );
      if (!match) return;
    }

    renderedCount++;
    const pType = String(item.patient_type || '').toUpperCase();
    const isOpd = (pType === 'OPD');
    const typeBadge = isOpd 
      ? '<span class="badge bg-primary text-white">OPD</span>' 
      : '<span class="badge bg-success text-white">IPD</span>';

    const debitAmt = Number(item.debit || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    
    let statusBadge = '';
    let actionBtn = '';
    let chkBox = '';

    if (item.is_billed) {
      statusBadge = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" title="${escapeHosDelQuotes(item.billed_reason)}">
        <i class='bx bx-lock-alt me-1'></i> ล็อค: ออกใบเสร็จแล้ว
      </span>`;
      actionBtn = `<button type="button" class="btn btn-sm btn-outline-secondary disabled" disabled title="รายการนี้มีใบเสร็จหรือประวัติรับชำระเงินแล้ว ไม่สามารถลบรายคนได้">
        <i class='bx bx-lock-alt'></i>
      </button>`;
      chkBox = '<input type="checkbox" class="form-check-input chk-hos-del-item" disabled title="ล็อคความปลอดภัย: มีใบเสร็จแล้ว">';
    } else {
      statusBadge = `<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
        <i class='bx bx-check-shield me-1'></i> ปลอดภัย (ยังไม่ออกบิล)
      </span>`;
      actionBtn = `<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteSinglePatient('${item.vn_an}', '${isOpd ? 'opd' : 'ipd'}', '${escapeHosDelQuotes(item.ptname)}', ${item.debit})" title="ลบลูกหนี้รายนี้">
        <i class='bx bx-trash'></i>
      </button>`;
      chkBox = `<input type="checkbox" class="form-check-input chk-hos-del-item" data-vnan="${item.vn_an}" data-type="${isOpd ? 'opd' : 'ipd'}" data-debit="${item.debit}" data-name="${escapeHosDelQuotes(item.ptname)}" onchange="updateHosDelSelectedCount()">`;
    }

    html += `
      <tr class="${item.is_billed ? 'table-light' : ''}">
        <td class="text-center">${chkBox}</td>
        <td class="text-center text-muted small">${renderedCount}</td>
        <td class="text-center small">${item.vstdate_th || item.vstdate || '-'}</td>
        <td class="text-center">${typeBadge}</td>
        <td class="text-center font-monospace fw-bold text-dark">${item.vn_an}</td>
        <td class="text-center font-monospace">${item.hn}</td>
        <td class="text-start fw-semibold text-dark">${item.ptname || '-'}</td>
        <td class="text-start small" title="${escapeHosDelQuotes(item.pttype_name)}"><span class="badge bg-light text-dark border">${item.pttype}</span> ${item.pttype_name || ''}</td>
        <td class="text-start small">
          <div class="fw-bold text-primary font-monospace">${item.account_code || '-'}</div>
          <div class="text-muted small">${item.account_name || ''}</div>
        </td>
        <td class="text-end fw-bold text-dark">${debitAmt}</td>
        <td class="text-center">${statusBadge}</td>
        <td class="text-center">${actionBtn}</td>
      </tr>
    `;
  });

  if (renderedCount === 0) {
    html = `
      <tr>
        <td colspan="12" class="text-center py-5 text-muted">
          <i class='bx bx-search-alt fs-1 d-block mb-2 text-secondary'></i>
          ไม่พบข้อมูลลูกหนี้ที่ตรงกับเงื่อนไขการค้นหา
        </td>
      </tr>
    `;
  }

  tbody.innerHTML = html;

  const footerCount = document.getElementById('hos_del_footer_count');
  if (footerCount) {
    footerCount.textContent = `แสดง ${renderedCount.toLocaleString()} จาก ${currentDeletePatientsList.length.toLocaleString()} รายการ`;
  }

  updateHosDelSelectedCount();
}

function toggleAllHosDelCheckboxes(master) {
  const status = master.checked;
  const checkboxes = document.querySelectorAll('#tbodyHosDeletePatients .chk-hos-del-item:not(:disabled)');
  checkboxes.forEach(function(chk) {
    const row = chk.closest('tr');
    if (row && row.style.display !== 'none') {
      chk.checked = status;
    }
  });
  updateHosDelSelectedCount();
}

function updateHosDelSelectedCount() {
  const visibleCheckboxes = document.querySelectorAll('#tbodyHosDeletePatients tr:not([style*="display: none"]) .chk-hos-del-item:not(:disabled)');
  const checkedBoxes = document.querySelectorAll('#tbodyHosDeletePatients tr:not([style*="display: none"]) .chk-hos-del-item:checked');
  const count = checkedBoxes.length;

  const countBadge = document.getElementById('hos_del_selected_count');
  if (countBadge) countBadge.textContent = count.toLocaleString();

  const btnCount = document.getElementById('hos_del_btn_count');
  if (btnCount) btnCount.textContent = count.toLocaleString();

  const delBtn = document.getElementById('btnDeleteSelectedPatients');
  if (delBtn) {
    delBtn.disabled = (count === 0);
  }

  const master = document.getElementById('chkHosDelSelectAll');
  if (master) {
    const totalVisible = visibleCheckboxes.length;
    master.checked = (totalVisible > 0 && count === totalVisible);
    master.indeterminate = (count > 0 && count < totalVisible);
  }
}

async function deleteSinglePatient(vnAn, patientType, ptname, debit) {
  const debitFormatted = Number(debit || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const confirm = await Swal.fire({
    title: 'ยืนยันลบลูกหนี้รายบุคคล?',
    html: `
      <div class="text-start">
        <div class="alert alert-warning py-2 px-3 mb-2 small">
          <i class='bx bx-info-circle me-1'></i> ระบบจะลบข้อมูลลูกหนี้และรายการแยกรับชำระ (CR/SSS) ที่ยังไม่ผูกมัดทางการเงินของเคสนี้
        </div>
        <table class="table table-sm table-borderless small mb-0">
          <tr><td class="text-muted" style="width: 100px;">ชื่อ-สกุล:</td><td class="fw-bold text-dark">${ptname}</td></tr>
          <tr><td class="text-muted">VN / AN:</td><td class="fw-bold text-primary">${vnAn} (${patientType.toUpperCase()})</td></tr>
          <tr><td class="text-muted">ยอดลูกหนี้:</td><td class="fw-bold text-danger">${debitFormatted} บาท</td></tr>
        </table>
      </div>
    `,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#64748b',
    confirmButtonText: '<i class="bx bx-trash me-1"></i> ยืนยันการลบ',
    cancelButtonText: 'ยกเลิก'
  });

  if (!confirm.isConfirmed) return;

  Swal.fire({
    title: 'กำลังลบข้อมูลลูกหนี้...',
    allowOutsideClick: false,
    didOpen: () => Swal.showLoading()
  });

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: {
      action: 'delete_selected_patients',
      items: [{ vn_an: vnAn, patient_type: patientType }],
      keys: [vnAn],
      force: 0
    },
    dataType: 'json',
    success: function(res) {
      if (res.status === 'success') {
        Swal.fire({
          icon: 'success',
          title: 'ลบสำเร็จ',
          text: `ลบข้อมูลลูกหนี้ของ ${ptname} (${vnAn}) เรียบร้อยแล้ว`,
          timer: 1500,
          showConfirmButton: false
        });
        loadDeletePatientsTable();
        loadDeleteAccountsDropdown(true);
      } else {
        Swal.fire({
          icon: 'error',
          title: 'ไม่สามารถลบได้',
          text: res.message || 'เกิดข้อผิดพลาดในการลบ'
        });
      }
    },
    error: function(xhr, status, err) {
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาดในการเรียก API',
        text: xhr.responseText || err
      });
    }
  });
}

async function deleteSelectedPatients() {
  const checkedBoxes = document.querySelectorAll('#tbodyHosDeletePatients .chk-hos-del-item:checked');
  if (checkedBoxes.length === 0) {
    Swal.fire({ icon: 'warning', title: 'กรุณาเลือกรายการที่ต้องการลบ', text: 'ติ๊กเครื่องหมายถูกหน้ารายการที่ต้องการลบ' });
    return;
  }

  const items = [];
  let totalDebit = 0;
  checkedBoxes.forEach(function(chk) {
    const vnan = chk.getAttribute('data-vnan');
    const ptype = chk.getAttribute('data-type');
    const debit = parseFloat(chk.getAttribute('data-debit')) || 0;
    if (vnan && ptype) {
      items.push({ vn_an: vnan, patient_type: ptype });
      totalDebit += debit;
    }
  });

  const count = items.length;
  const debitFormatted = totalDebit.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  const confirm = await Swal.fire({
    title: `ยืนยันลบลูกหนี้ที่เลือก ${count} รายการ?`,
    html: `
      <div class="text-start">
        <div class="alert alert-warning py-2 px-3 mb-2 small">
          <i class='bx bx-shield-quarter me-1'></i> รายการที่เลือกลบทั้งหมดเป็นเคสที่ <strong class="text-success">ปลอดภัย (ยังไม่ออกใบเสร็จ)</strong>
        </div>
        <p class="mb-1 small"><strong>จำนวนรายการ:</strong> <span class="badge bg-danger fs-6">${count}</span> ราย</p>
        <p class="mb-0 small"><strong>ยอดลูกหนี้รวม:</strong> <span class="text-danger fw-bold fs-6">${debitFormatted}</span> บาท</p>
      </div>
    `,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#64748b',
    confirmButtonText: `<i class="bx bx-trash me-1"></i> ยืนยันลบ ${count} รายการ`,
    cancelButtonText: 'ยกเลิก'
  });

  if (!confirm.isConfirmed) return;

  Swal.fire({
    title: `กำลังลบข้อมูล ${count} รายการ...`,
    allowOutsideClick: false,
    didOpen: () => Swal.showLoading()
  });

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: {
      action: 'delete_selected_patients',
      items: items,
      keys: items.map(function(it) { return it.vn_an; }),
      force: 0
    },
    dataType: 'json',
    success: function(res) {
      if (res.status === 'success') {
        Swal.fire({
          icon: 'success',
          title: 'ลบสำเร็จ',
          text: `ลบข้อมูลลูกหนี้สำเร็จ ${res.deleted_count || count} รายการ`,
          timer: 1800,
          showConfirmButton: false
        });
        loadDeletePatientsTable();
        loadDeleteAccountsDropdown(true);
      } else {
        Swal.fire({
          icon: 'error',
          title: 'ไม่สามารถลบได้',
          text: res.message || 'เกิดข้อผิดพลาดในการลบ'
        });
      }
    },
    error: function(xhr, status, err) {
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาดในการเรียก API',
        text: xhr.responseText || err
      });
    }
  });
}

// ====================================================================================
// ลบข้อมูลลูกหนี้สิทธิอย่างปลอดภัย (Safe Rollback)
// ระบบ 2 ขั้นตอน: ตรวจสอบความปลอดภัย (Check Safety) -> ยืนยันตามเงื่อนไข (Confirm) -> ดำเนินการลบ (Delete)
// ====================================================================================
async function executeSafeDeleteHos() {
  const isMonthMode = document.getElementById('hos_delete_mode_month').checked;
  const mode = isMonthMode ? 'month' : 'range';
  const monthtxt = document.getElementById('hos_delete_month').value.trim();
  const dateStart = document.getElementById('hos_delete_date_start') ? document.getElementById('hos_delete_date_start').value.trim() : '';
  const dateEnd = document.getElementById('hos_delete_date_end') ? document.getElementById('hos_delete_date_end').value.trim() : '';
  const patientType = document.getElementById('hos_delete_patient_type').value;
  const accCode = document.getElementById('hos_delete_acc').value.trim();

  // ตรวจสอบความถูกต้องของ Input
  if (isMonthMode) {
    if (!monthtxt) {
      Swal.fire({ icon: 'warning', title: 'กรุณาระบุงวดเดือน', text: 'ตัวอย่างเช่น 8-2026' });
      return;
    }
  } else {
    if (!dateStart || !dateEnd) {
      Swal.fire({ icon: 'warning', title: 'กรุณาระบุช่วงวันที่ให้ครบถ้วน', text: 'ตัวอย่างเช่น 01/08/2569 ถึง 31/08/2569' });
      return;
    }
  }

  // 1. ตรวจสอบความปลอดภัยทางการเงิน (Pre-check Safety)
  Swal.fire({
    title: 'กำลังตรวจสอบความปลอดภัยทางการเงิน...',
    html: '<div class="text-muted mt-2" style="font-size: 13.5px;"><i class="bx bx-loader-alt bx-spin me-1"></i> ตรวจสอบสถานะใบเสร็จ, ประวัติชำระเงิน และทะเบียนคุมลูกหนี้</div>',
    allowOutsideClick: false,
    didOpen: () => { Swal.showLoading(); }
  });

  const checkPayload = {
    action: 'check_delete_safety',
    mode: mode,
    monthtxt: monthtxt,
    date_start: dateStart,
    date_end: dateEnd,
    patient_type: patientType,
    accountcode: accCode
  };

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: checkPayload,
    dataType: 'json',
    success: async function(res) {
      if (res.status !== 'success') {
        Swal.fire({
          icon: 'error',
          title: 'ตรวจสอบข้อมูลไม่สำเร็จ',
          text: res.message || 'ไม่สามารถตรวจสอบข้อมูลความปลอดภัยได้'
        });
        return;
      }

      const data = res.data || res;
      if (!data || data.total_cases === 0) {
        Swal.fire({
          icon: 'info',
          title: 'ไม่พบข้อมูลที่ตรงกับเงื่อนไข',
          html: `<div class="text-start alert alert-light border mt-2 py-2 px-3 small">เงื่อนไข: <strong>${data ? data.criteria_desc : ''}</strong></div>`
        });
        return;
      }

      // Payload สำหรับการเรียก delete_batch
      const deletePayload = {
        action: 'delete_batch',
        mode: mode,
        monthtxt: monthtxt,
        date_start: dateStart,
        date_end: dateEnd,
        patient_type: patientType,
        accountcode: accCode
      };

      // -------------------------------------------------------------
      // กรณีที่ 1: ไม่มีเคสที่ออกใบเสร็จเลย (ทุกเคสยังไม่ออกใบเสร็จ)
      // -------------------------------------------------------------
      if (data.total_billed === 0) {
        const confirmRes = await Swal.fire({
          title: 'ยืนยันการลบข้อมูลลูกหนี้?',
          html: `
            <div class="text-start">
              <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3" style="font-size: 13.5px;">
                <i class='bx bx-check-shield fs-4 text-success'></i>
                <div><strong>ตรวจสอบความปลอดภัยแล้ว:</strong> ไม่พบรายการที่ออกใบเสร็จหรือรับชำระเงิน</div>
              </div>
              <ul class="list-unstyled mb-2" style="font-size: 13.5px; line-height: 1.8;">
                <li><strong>เงื่อนไข:</strong> <span class="text-primary fw-bold">${data.criteria_desc}</span></li>
                <li><strong>จำนวนที่จะลบ:</strong> <span class="badge bg-danger fs-6">${data.total_cases.toLocaleString()}</span> รายการ</li>
                ${data.opd.total > 0 ? `<li>• ผู้ป่วยนอก (OPD): ${data.opd.total.toLocaleString()} รายการ</li>` : ''}
                ${data.ipd.total > 0 ? `<li>• ผู้ป่วยใน (IPD): ${data.ipd.total.toLocaleString()} รายการ</li>` : ''}
              </ul>
              <p class="text-danger small mt-3 mb-0"><i class='bx bx-error-circle me-1'></i> คำเตือน: ข้อมูลที่ถูกลบจะไม่สามารถกู้คืนได้</p>
            </div>
          `,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#ef4444',
          cancelButtonColor: '#64748b',
          confirmButtonText: '<i class="bx bx-trash me-1"></i> ยืนยันการลบข้อมูล',
          cancelButtonText: 'ยกเลิก'
        });

        if (confirmRes.isConfirmed) {
          sendDeleteRequest(deletePayload, 'unbilled_only', data.criteria_desc);
        }
        return;
      }

      // -------------------------------------------------------------
      // กรณีที่ 2: ตรวจพบเคสที่มีใบเสร็จรับเงินหรือการชำระเงินแล้ว!
      // (ต้องตรวจสอบและยืนยันก่อนเสมอ ตามข้อกำหนดผู้ใช้)
      // -------------------------------------------------------------
      const c10Warning = (data.total_c10_confirmed > 0) 
        ? `<div class="alert alert-danger py-1 px-2 mb-2 small"><i class='bx bx-error me-1'></i> ตรวจพบการยืนยันตั้งลูกหนี้ในทะเบียนคุมแล้ว: <strong>${Number(data.total_c10_confirmed).toLocaleString('th-TH', {minimumFractionDigits: 2})} บาท</strong></div>` 
        : '';

      const billedModalRes = await Swal.fire({
        title: 'ตรวจพบเคสที่มีใบเสร็จรับเงิน!',
        html: `
          <div class="text-start">
            <div class="alert alert-warning d-flex align-items-start gap-2 py-2 px-3 mb-3" style="background-color: #fffbeb; border: 1px solid #fcd34d;">
              <i class='bx bx-error-circle fs-4 text-warning mt-1'></i>
              <div style="font-size: 13.5px;">
                <strong class="text-dark">มีเคสที่ออกใบเสร็จรับเงินหรือรับชำระเงินแล้ว</strong>
                <div class="text-muted">เพื่อความปลอดภัยทางบัญชี กรุณาตรวจสอบและเลือกรูปแบบการลบข้อมูล</div>
              </div>
            </div>
            ${c10Warning}
            <div class="row g-2 mb-3 text-center">
              <div class="col-4">
                <div class="p-2 border rounded bg-light">
                  <small class="text-muted d-block" style="font-size: 11px;">ข้อมูลทั้งหมด</small>
                  <strong class="fs-6 text-dark">${data.total_cases.toLocaleString()}</strong> <small>รายการ</small>
                </div>
              </div>
              <div class="col-4">
                <div class="p-2 border rounded bg-light border-success">
                  <small class="text-success fw-bold d-block" style="font-size: 11px;">ยังไม่ออกใบเสร็จ</small>
                  <strong class="fs-6 text-success">${data.total_unbilled.toLocaleString()}</strong> <small class="text-success">รายการ</small>
                </div>
              </div>
              <div class="col-4">
                <div class="p-2 border rounded bg-light border-danger">
                  <small class="text-danger fw-bold d-block" style="font-size: 11px;">มีใบเสร็จแล้ว</small>
                  <strong class="fs-6 text-danger">${data.total_billed.toLocaleString()}</strong> <small class="text-danger">รายการ</small>
                </div>
              </div>
            </div>
            <p class="mb-1 fw-bold text-dark" style="font-size: 13.5px;">กรุณาเลือกรูปแบบการดำเนินการ:</p>
            <div class="small text-muted mb-0" style="line-height: 1.6;">
              ${data.total_unbilled > 0 ? `• <strong>ลบเฉพาะที่ยังไม่ออกใบเสร็จ:</strong> ปลอดภัย 100% ระบบจะลบ ${data.total_unbilled.toLocaleString()} รายการ และเก็บ ${data.total_billed.toLocaleString()} รายการที่มีใบเสร็จไว้<br>` : ''}
              • <strong>ยืนยันลบทั้งหมด:</strong> บังคับลบทั้ง ${data.total_cases.toLocaleString()} รายการ (รวมเคสที่มีใบเสร็จ)
            </div>
          </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        showDenyButton: (data.total_unbilled > 0),
        confirmButtonColor: (data.total_unbilled > 0) ? '#2563eb' : '#dc2626',
        denyButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: (data.total_unbilled > 0) 
          ? `<i class="bx bx-check-shield me-1"></i> ลบเฉพาะที่ยังไม่ออกใบเสร็จ (${data.total_unbilled.toLocaleString()})`
          : `<i class="bx bx-trash me-1"></i> ยืนยันลบทั้งหมด (${data.total_cases.toLocaleString()})`,
        denyButtonText: `<i class="bx bx-trash me-1"></i> ยืนยันลบทั้งหมด (${data.total_cases.toLocaleString()})`,
        cancelButtonText: 'ยกเลิก'
      });

      // ดำเนินการตามตัวเลือกที่ผู้ใช้เลือก
      if (data.total_unbilled > 0 && billedModalRes.isConfirmed) {
        // เลือก: ลบเฉพาะที่ยังไม่ออกใบเสร็จ
        sendDeleteRequest(deletePayload, 'unbilled_only', data.criteria_desc);
      } else if ((data.total_unbilled === 0 && billedModalRes.isConfirmed) || (data.total_unbilled > 0 && billedModalRes.isDenied)) {
        // เลือก: ยืนยันลบทั้งหมด (ต้องยืนยันซ้ำเพื่อความปลอดภัยทางการเงิน)
        const doubleConfirm = await Swal.fire({
          title: 'ยืนยันลบข้อมูลทั้งหมดรวมเคสที่มีใบเสร็จ?',
          html: `
            <div class="text-start">
              <div class="alert alert-danger py-2 px-3 mb-3" style="font-size: 13.5px;">
                <i class='bx bx-error-alt me-1'></i> <strong>คำเตือนระดับสูง:</strong> คุณกำลังจะลบรายการที่มีการออกใบเสร็จรับเงินหรือชำระเงินแล้วจำนวน <strong>${data.total_billed.toLocaleString()}</strong> รายการ
              </div>
              <p class="small text-muted mb-2">การลบข้อมูลนี้อาจทำให้ยอดลูกหนี้ขัดแย้งกับรายงานการเงินและใบเสร็จรับเงิน</p>
              <p class="small fw-bold text-dark mb-0">หากต้องการดำเนินการต่อ กรุณากดยืนยัน</p>
            </div>
          `,
          icon: 'error',
          showCancelButton: true,
          confirmButtonColor: '#dc2626',
          cancelButtonColor: '#64748b',
          confirmButtonText: '<i class="bx bx-trash me-1"></i> ยืนยันลบทั้งหมดจริง',
          cancelButtonText: 'ยกเลิก'
        });

        if (doubleConfirm.isConfirmed) {
          sendDeleteRequest(deletePayload, 'all_force', data.criteria_desc);
        }
      }
    },
    error: function(xhr, status, err) {
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาดในการตรวจสอบความปลอดภัย',
        text: xhr.responseText || err
      });
    }
  });
}

// ฟังก์ชันส่งคำขอลบข้อมูลไปยัง API (delete_batch)
function sendDeleteRequest(payload, deleteScope, criteriaDesc) {
  payload.delete_scope = deleteScope;

  Swal.fire({
    title: 'กำลังดำเนินการลบข้อมูล...',
    html: '<div class="text-muted mt-2" style="font-size: 13.5px;"><i class="bx bx-loader-alt bx-spin me-1"></i> กำลังลบข้อมูลแบบ Cascade ภายใต้ Transaction</div>',
    allowOutsideClick: false,
    didOpen: () => { Swal.showLoading(); }
  });

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: payload,
    dataType: 'json',
    success: function(res) {
      if (res.status === 'success') {
        Swal.fire({
          icon: 'success',
          title: 'ลบข้อมูลสำเร็จ',
          html: `
            <div class="text-start">
              <p class="mb-2 text-dark">ลบข้อมูลลูกหนี้เรียบร้อยแล้ว</p>
              <ul class="list-unstyled small text-muted mb-0" style="line-height: 1.8;">
                <li><strong>เงื่อนไข:</strong> ${res.criteria_desc || criteriaDesc}</li>
                <li><strong>รูปแบบ:</strong> ${res.delete_scope === 'unbilled_only' ? 'ลบเฉพาะเคสที่ยังไม่ออกใบเสร็จ' : 'ลบทั้งหมดตามที่ยืนยัน'}</li>
                <li><strong>จำนวนที่ลบ:</strong> <span class="badge bg-success fs-6">${res.total_deleted.toLocaleString()}</span> รายการ</li>
                ${res.deleted_opd > 0 ? `<li>• OPD: ${res.deleted_opd.toLocaleString()} รายการ</li>` : ''}
                ${res.deleted_ipd > 0 ? `<li>• IPD: ${res.deleted_ipd.toLocaleString()} รายการ</li>` : ''}
              </ul>
            </div>
          `
        }).then(() => {
          location.reload();
        });
      } else {
        Swal.fire({
          icon: 'error',
          title: 'ไม่สามารถลบข้อมูลได้',
          text: res.message
        });
      }
    },
    error: function(xhr, status, err) {
      Swal.fire({
        icon: 'error',
        title: 'เกิดข้อผิดพลาดในการเรียก API',
        text: xhr.responseText || err
      });
    }
  });
}

// ผูก Event Listener เมื่อ Modal กำลังจะเปิด ให้ตั้งค่าตัวเลือกเดือนเสมอ
$(document).on('show.bs.modal', '#modalDirectDebtorPull', function() {
  try {
    initHosMonthOptions();
    initHosThaiDatePicker();
  } catch (e) {}
  var modalEl = document.getElementById('modalDirectDebtorPull');
  if (modalEl && modalEl.parentElement !== document.body) {
    document.body.appendChild(modalEl);
  }
});

// เมื่อผู้ใช้สลับมาที่ Tab ลบข้อมูลลูกหนี้ปลอดภัย ให้โหลดรายชื่อผังบัญชีของเดือนที่เลือกอัตโนมัติ
$(document).on('shown.bs.tab', '#hos-delete-tab', function() {
  loadDeleteAccountsDropdown(true);
});

// Event Delegation สำรองสำหรับปุ่มเปิด Modal
$(document).on('click', '#btnOpenDirectHosPull', function(e) {
  e.preventDefault();
  openDirectHosPullModal();
});

// ====================================================================
// Patient-Level Inspection Modal (ดูรายละเอียดผู้ป่วยรายคนก่อนนำเข้า)
// ====================================================================
let currentHosPatientList = [];
let currentHosFilteredPatientList = [];
let currentHosPatientType = 'OPD';
let currentHosPatientPttype = '';
let hosPatientSortColumn = '';
let hosPatientSortDirection = 'asc';

function formatHosCid(cid) {
  if (!cid) return '-';
  const c = String(cid).trim();
  if (c.length === 13) {
    return `${c.substring(0, 1)}-${c.substring(1, 5)}-${c.substring(5, 10)}-${c.substring(10, 12)}-${c.substring(12)}`;
  }
  return c;
}

function openHosPatientPreviewModal(type, pttype) {
  if (!hosPreviewData) {
    Swal.fire({ icon: 'warning', title: 'กรุณากดตรวจสอบยอดก่อน', text: 'ไม่พบข้อมูลสรุปยอดจาก HOSxP' });
    return;
  }

  type = (type || 'OPD').toUpperCase();
  currentHosPatientType = type;
  currentHosPatientPttype = pttype;

  let rightItem = null;
  if (hosPreviewData && Array.isArray(hosPreviewData.rights)) {
    rightItem = hosPreviewData.rights.find(x => x.type === type && String(x.pttype) === String(pttype));
  }

  const pttypename = rightItem ? rightItem.pttypename : `สิทธิ ${pttype}`;
  const accCode = rightItem ? (rightItem.accountcode || '') : '';
  const accName = rightItem ? (rightItem.accountname || '') : '';
  const isOpd = (type === 'OPD');

  // ตั้งค่า Header ของ Sub-Modal
  const badgeTypeEl = document.getElementById('hos_sub_badge_type');
  if (badgeTypeEl) {
    badgeTypeEl.className = `badge ${isOpd ? 'bg-primary' : 'bg-success'} rounded-pill px-2 py-1`;
    badgeTypeEl.innerHTML = `<i class='bx ${isOpd ? 'bx-user' : 'bx-hotel'} me-1'></i>${type}`;
  }

  const badgePttypeEl = document.getElementById('hos_sub_badge_pttype');
  if (badgePttypeEl) {
    badgePttypeEl.textContent = `[${pttype}] ${pttypename}`;
  }

  const badgeAccEl = document.getElementById('hos_sub_badge_acc');
  if (badgeAccEl) {
    badgeAccEl.textContent = accCode ? `ผัง: ${accCode} (${accName})` : 'ยังไม่ได้ผูกผังบัญชี';
    badgeAccEl.className = accCode ? 'badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1' : 'badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1';
  }

  // คำนวณช่วงวันที่สำหรับแสดงที่ Subtitle
  const isMonth = document.getElementById('hos_mode_month').checked;
  const monthVal = document.getElementById('hos_month_input').value.trim();
  const dateStart = document.getElementById('hos_date_start').value;
  const dateEnd = document.getElementById('hos_date_end').value;

  const subtitleEl = document.getElementById('hos_sub_modal_subtitle');
  if (subtitleEl) {
    subtitleEl.textContent = isMonth ? `งวดเดือน: ${monthVal}` : `ช่วงวันที่: ${dateStart} ถึง ${dateEnd}`;
  }

  // รีเซ็ตการค้นหาและตัวกรองสถานะ
  const searchInput = document.getElementById('hos_sub_search_input');
  if (searchInput) searchInput.value = '';
  const rdoAll = document.getElementById('hos_sub_filter_all');
  if (rdoAll) rdoAll.checked = true;

  // รีเซ็ตการเรียงลำดับคอลัมน์
  hosPatientSortColumn = '';
  hosPatientSortDirection = 'asc';
  document.querySelectorAll('#tblHosPatientsPreview thead th.sortable').forEach(th => {
    th.classList.remove('sorted-asc', 'sorted-desc');
    const icon = th.querySelector('.sort-icon');
    if (icon) icon.className = 'bx bx-sort-alt-2 sort-icon';
  });

  // รีเซ็ตตัวเลขสรุป
  document.getElementById('hos_sub_total_cases').textContent = rightItem ? Number(rightItem.cases).toLocaleString() + ' ราย' : '-';
  document.getElementById('hos_sub_total_income').textContent = rightItem ? Number(rightItem.income).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿' : '-';
  document.getElementById('hos_sub_total_debit').textContent = rightItem ? Number(rightItem.debit).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿' : '-';

  document.getElementById('hos_sub_cnt_all').textContent = '0';
  document.getElementById('hos_sub_cnt_new').textContent = '0';
  document.getElementById('hos_sub_cnt_imported').textContent = '0';
  document.getElementById('hos_sub_cnt_billed').textContent = '0';

  // แสดง Loading Spinner และซ่อนตาราง
  document.getElementById('hos_sub_loading_box').style.display = 'block';
  document.getElementById('hos_sub_table_container').style.display = 'none';
  document.getElementById('hos_sub_limit_notice').style.display = 'none';

  // เปิด Sub-Modal
  const subModalEl = document.getElementById('modalHosPatientPreview');
  if (subModalEl) {
    if (subModalEl.parentElement !== document.body) {
      document.body.appendChild(subModalEl);
    }
    const bsModal = (typeof bootstrap !== 'undefined' && bootstrap.Modal)
      ? bootstrap.Modal.getOrCreateInstance(subModalEl)
      : (window.jQuery ? $('#modalHosPatientPreview').modal('show') : null);
    if (bsModal && typeof bsModal.show === 'function') {
      bsModal.show();
    }
  }

  // ส่งคำขอ AJAX ดึงรายชื่อผู้ป่วยจาก HOSxP
  let postData = {
    action: 'preview_patient_list',
    patient_type: type,
    pttype: pttype,
    mode: isMonth ? 'month' : 'range',
    limit: 1000
  };

  if (isMonth) {
    postData.month = monthVal;
  } else {
    postData.date_start = dateStart;
    postData.date_end = dateEnd;
  }

  $.ajax({
    url: 'apihos/api_direct_debtor_pull.php',
    type: 'POST',
    data: postData,
    dataType: 'json',
    success: function(res) {
      document.getElementById('hos_sub_loading_box').style.display = 'none';
      if (res.status === 'success') {
        currentHosPatientList = res.patients || [];
        renderHosPatientsTable(res);
      } else {
        document.getElementById('hos_sub_loading_box').style.display = 'block';
        document.getElementById('hos_sub_loading_box').innerHTML = `
          <div class="text-danger py-4">
            <i class='bx bx-error fs-1 mb-2'></i>
            <h6 class="fw-bold">ไม่สามารถดึงข้อมูลรายชื่อผู้ป่วยได้</h6>
            <p class="small text-muted mb-0">${res.message || 'เกิดข้อผิดพลาดในการติดต่อ HOSxP'}</p>
          </div>
        `;
      }
    },
    error: function(xhr, status, err) {
      document.getElementById('hos_sub_loading_box').style.display = 'block';
      document.getElementById('hos_sub_loading_box').innerHTML = `
        <div class="text-danger py-4">
          <i class='bx bx-error fs-1 mb-2'></i>
          <h6 class="fw-bold">เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์</h6>
          <p class="small text-muted mb-0">${xhr.responseText || err}</p>
        </div>
      `;
    }
  });
}

function renderHosPatientsTable(res) {
  // สรุปยอดจริงจาก response
  document.getElementById('hos_sub_total_cases').textContent = Number(res.total_cases).toLocaleString() + ' ราย';
  document.getElementById('hos_sub_total_income').textContent = Number(res.sum_income).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿';
  document.getElementById('hos_sub_total_debit').textContent = Number(res.sum_debit).toLocaleString(undefined, {minimumFractionDigits: 2}) + ' ฿';

  // นับสถานะ
  let cntNew = 0;
  let cntImported = 0;
  let cntBilled = 0;

  currentHosPatientList.forEach(p => {
    if (p.edhs_status === 'BILLED') cntBilled++;
    else if (p.edhs_status === 'IMPORTED') cntImported++;
    else cntNew++;
  });

  document.getElementById('hos_sub_cnt_all').textContent = currentHosPatientList.length;
  document.getElementById('hos_sub_cnt_new').textContent = cntNew;
  document.getElementById('hos_sub_cnt_imported').textContent = cntImported;
  document.getElementById('hos_sub_cnt_billed').textContent = cntBilled;

  // เตือนกรณีเคสทั้งหมดเกิน Limit
  const limitNotice = document.getElementById('hos_sub_limit_notice');
  if (limitNotice) {
    if (res.total_cases > res.showing_count) {
      limitNotice.textContent = `(แสดง ${res.showing_count} รายแรก จากทั้งหมด ${Number(res.total_cases).toLocaleString()} ราย)`;
      limitNotice.style.display = 'inline-block';
    } else {
      limitNotice.style.display = 'none';
    }
  }

  // เรนเดอร์ตารางและแสดงผล
  filterHosPatientTable();
  updateHosSubSelectionSummary();
  document.getElementById('hos_sub_table_container').style.display = 'block';
}

// เรียงลำดับตารางรายชื่อผู้ป่วยใน Sub-Modal
function sortHosPatientTable(column) {
  if (column === 'default') {
    hosPatientSortColumn = '';
    hosPatientSortDirection = 'asc';
  } else if (hosPatientSortColumn === column) {
    hosPatientSortDirection = (hosPatientSortDirection === 'asc') ? 'desc' : 'asc';
  } else {
    hosPatientSortColumn = column;
    hosPatientSortDirection = ['income', 'paid_money', 'rcpt_money', 'debit', 'age'].includes(column) ? 'desc' : 'asc';
  }

  // อัปเดตไอคอนบนหัวตาราง
  document.querySelectorAll('#tblHosPatientsPreview thead th.sortable').forEach(th => {
    th.classList.remove('sorted-asc', 'sorted-desc');
    const icon = th.querySelector('.sort-icon');
    if (icon) icon.className = 'bx bx-sort-alt-2 sort-icon';
  });

  if (hosPatientSortColumn) {
    const activeTh = document.querySelector(`#tblHosPatientsPreview thead th[data-col="${hosPatientSortColumn}"]`);
    if (activeTh) {
      activeTh.classList.add(hosPatientSortDirection === 'asc' ? 'sorted-asc' : 'sorted-desc');
      const icon = activeTh.querySelector('.sort-icon');
      if (icon) {
        icon.className = `bx ${hosPatientSortDirection === 'asc' ? 'bx-sort-up' : 'bx-sort-down'} sort-icon`;
      }
    }
  }

  filterHosPatientTable();
}

function filterHosPatientTable() {
  const searchInput = document.getElementById('hos_sub_search_input');
  const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
  
  const selectedRadio = document.querySelector('input[name="hos_sub_status_filter"]:checked');
  const statusFilter = selectedRadio ? selectedRadio.value : 'ALL';

  const tbody = document.getElementById('tbodyHosPatientsPreview');
  if (!tbody) return;

  let filtered = currentHosPatientList.filter(p => {
    // กรองสถานะ
    if (statusFilter !== 'ALL') {
      if (statusFilter === 'NEW' && p.edhs_status !== 'NEW') return false;
      if (statusFilter === 'IMPORTED' && p.edhs_status !== 'IMPORTED') return false;
      if (statusFilter === 'BILLED' && p.edhs_status !== 'BILLED') return false;
    }

    // กรองค้นหา
    if (query) {
      const matchVn = (p.vn_an || '').toLowerCase().includes(query);
      const matchHn = (p.hn || '').toLowerCase().includes(query);
      const matchName = (p.ptname || '').toLowerCase().includes(query);
      const matchCid = (p.cid || '').toLowerCase().includes(query);
      const matchPdx = (p.pdx || '').toLowerCase().includes(query);
      const matchDep = (p.department || '').toLowerCase().includes(query);
      const matchHos = ((p.hospmain || '') + ' ' + (p.hospmain_name || '')).toLowerCase().includes(query);
      return matchVn || matchHn || matchName || matchCid || matchPdx || matchDep || matchHos;
    }
    return true;
  });

  if (filtered.length === 0) {
    currentHosFilteredPatientList = [];
    tbody.innerHTML = `
      <tr>
        <td colspan="16" class="text-center py-5 text-muted">
          <i class='bx bx-search-alt fs-1 d-block mb-2 text-secondary opacity-50'></i>
          <span class="fw-semibold">ไม่พบรายชื่อผู้ป่วยที่ตรงกับเงื่อนไข</span>
        </td>
      </tr>
    `;
    document.getElementById('hos_sub_footer_count').textContent = `แสดง 0 จาก ${currentHosPatientList.length} รายการ`;
    updateHosSubSelectionSummary();
    return;
  }

  // เรียงลำดับข้อมูล
  if (hosPatientSortColumn) {
    const col = hosPatientSortColumn;
    const dir = hosPatientSortDirection;
    filtered.sort((a, b) => {
      let valA = a[col];
      let valB = b[col];

      if (['income', 'paid_money', 'rcpt_money', 'debit', 'age'].includes(col)) {
        const numA = parseFloat(valA) || 0;
        const numB = parseFloat(valB) || 0;
        return dir === 'asc' ? numA - numB : numB - numA;
      }

      if (col === 'service_date') {
        const dtA = (a.service_date || '') + ' ' + (a.service_time || '');
        const dtB = (b.service_date || '') + ' ' + (b.service_time || '');
        return dir === 'asc' ? dtA.localeCompare(dtB) : dtB.localeCompare(dtA);
      }

      if (col === 'hospmain') {
        const strA = (a.hospmain || '') + ' ' + (a.hospmain_name || '');
        const strB = (b.hospmain || '') + ' ' + (b.hospmain_name || '');
        const cmp = strA.localeCompare(strB, 'th', { sensitivity: 'base', numeric: true });
        return dir === 'asc' ? cmp : -cmp;
      }

      const strA = String(valA || '');
      const strB = String(valB || '');
      const cmp = strA.localeCompare(strB, 'th', { sensitivity: 'base', numeric: true });
      return dir === 'asc' ? cmp : -cmp;
    });
  }

  currentHosFilteredPatientList = filtered;
  const rightKey = `${currentHosPatientType}:${currentHosPatientPttype}`;
  const exMap = (hosExcludedPatients && hosExcludedPatients[rightKey]) ? hosExcludedPatients[rightKey] : {};

  let rowsHtml = '';
  filtered.forEach((p, idx) => {
    const isBilled = (p.edhs_status === 'BILLED');
    const isExcluded = !!exMap[p.vn_an];
    const isChecked = !isBilled && !isExcluded;

    let chkHtml = '';
    if (isBilled) {
      chkHtml = `<input type="checkbox" class="form-check-input hos-patient-checkbox" disabled title="มีบิล/ตัดแล้ว ไม่สามารถเลือกได้">`;
    } else {
      chkHtml = `<input type="checkbox" class="form-check-input hos-patient-checkbox" data-vn-an="${p.vn_an}" ${isChecked ? 'checked' : ''} onchange="onHosPatientCheckboxChange(this, '${p.vn_an}')">`;
    }

    let statusBadge = '';
    if (p.edhs_status === 'BILLED') {
      statusBadge = `<span class="badge bg-danger text-white rounded-pill px-2.5 py-1.5 fw-bold shadow-xs" style="font-size: 11px;"><i class='bx bx-lock-alt me-1'></i>มีบิล/ตัดแล้ว</span>`;
    } else if (p.edhs_status === 'IMPORTED') {
      statusBadge = `<span class="badge bg-secondary text-white rounded-pill px-2.5 py-1.5 fw-bold shadow-xs" style="font-size: 11px;"><i class='bx bx-check me-1'></i>นำเข้าแล้ว</span>`;
    } else {
      statusBadge = `<span class="badge bg-success text-white rounded-pill px-2.5 py-1.5 fw-bold shadow-xs" style="font-size: 11px;"><i class='bx bx-plus-circle me-1'></i>ยังไม่เคยนำเข้า</span>`;
    }

    const timeStr = p.service_time ? ` <span class="text-secondary fw-semibold ms-1" style="font-size: 11.5px; white-space: nowrap;"><i class='bx bx-time-five me-0.5'></i>${p.service_time} น.</span>` : '';
    const sexAgeStr = `<span class="fw-bold text-dark">${p.sex || '-'}</span> <span class="badge bg-light text-dark border font-monospace ms-1 px-1.5 py-0.5" style="font-size: 11px; white-space: nowrap;">${p.age ? p.age + ' ปี' : '-'}</span>`;
    const pdxBadge = p.pdx ? `<span class="hos-cell-pdx">${p.pdx}</span>` : '<span class="text-muted">-</span>';

    const debitVal = parseFloat(p.debit || 0);
    const debitClass = (debitVal > 0) ? (currentHosPatientType === 'OPD' ? 'text-primary fw-bold' : 'text-success fw-bold') : 'text-secondary fw-semibold';

    // คอลัมน์ hosmain แสดง [รหัส รพ.] ชื่อ รพ.
    let hosmainHtml = '';
    if (p.hospmain) {
      const hName = p.hospmain_name ? p.hospmain_name : '';
      hosmainHtml = `<span class="fw-bold font-monospace text-primary">[${p.hospmain}]</span> <span class="text-dark fw-semibold ms-1">${hName}</span>`;
    } else {
      hosmainHtml = '<span class="text-muted">-</span>';
    }

    const trClass = isExcluded ? 'hos-row-excluded' : '';

    rowsHtml += `
      <tr class="${trClass}">
        <td class="text-center">${chkHtml}</td>
        <td class="text-center"><span class="hos-cell-idx">${idx + 1}</span></td>
        <td class="text-center hos-cell-vn">${p.vn_an}</td>
        <td class="text-center hos-cell-hn">${p.hn}</td>
        <td class="text-start hos-cell-name">${p.ptname || '-'}</td>
        <td class="text-center hos-cell-cid">${formatHosCid(p.cid)}</td>
        <td class="text-center" style="white-space: nowrap;">${sexAgeStr}</td>
        <td class="text-center" style="white-space: nowrap;"><span class="fw-bold text-dark">${p.service_date_th || p.service_date}</span>${timeStr}</td>
        <td class="text-start" style="white-space: nowrap;"><span class="fw-semibold text-dark">${p.department || '-'}</span></td>
        <td class="text-center" style="white-space: nowrap;">${pdxBadge}</td>
        <td class="text-end fw-bold text-dark">${Number(p.income).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
        <td class="text-end fw-semibold text-secondary">${Number(p.paid_money).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
        <td class="text-end fw-semibold text-success">${Number(p.rcpt_money).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
        <td class="text-end ${debitClass}">${Number(p.debit).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
        <td class="text-center" style="white-space: nowrap;">${statusBadge}</td>
        <td class="text-start" style="white-space: nowrap;">${hosmainHtml}</td>
      </tr>
    `;
  });

  tbody.innerHTML = rowsHtml;
  document.getElementById('hos_sub_footer_count').textContent = `แสดง ${filtered.length.toLocaleString()} จากทั้งหมด ${currentHosPatientList.length.toLocaleString()} รายการ`;
  updateHosSubSelectionSummary();
}

// เมื่อติ๊กเลือก/ไม่เลือกผู้ป่วยรายคนใน Sub-Modal
function onHosPatientCheckboxChange(chk, vn_an) {
  const rightKey = `${currentHosPatientType}:${currentHosPatientPttype}`;
  if (!hosExcludedPatients[rightKey]) {
    hosExcludedPatients[rightKey] = {};
  }

  const p = currentHosPatientList.find(x => x.vn_an === vn_an);
  const isChecked = chk.checked;
  const tr = chk.closest('tr');

  if (isChecked) {
    // ผู้ใช้ติ๊กเอา: ลบออกจาก Excluded List
    delete hosExcludedPatients[rightKey][vn_an];
    if (tr) tr.classList.remove('hos-row-excluded');
  } else {
    // ผู้ใช้ติ๊กไม่เอา: เพิ่มเข้า Excluded List
    hosExcludedPatients[rightKey][vn_an] = {
      vn_an: vn_an,
      hn: p ? p.hn : '',
      ptname: p ? p.ptname : '',
      debit: p ? parseFloat(p.debit || 0) : 0,
      income: p ? parseFloat(p.income || 0) : 0
    };
    if (tr) tr.classList.add('hos-row-excluded');
  }

  updateHosSubSelectionSummary();
  updateHosRightRowDisplay(currentHosPatientType, currentHosPatientPttype);
  updateHosSelectedSummary();
}

// Master Checkbox ที่หัวตารางรายคน
function toggleAllHosPatientCheckboxes(masterChk) {
  selectAllHosPatients(masterChk.checked);
}

// เลือกทั้งหมด / ยกเลิกทั้งหมด ใน Sub-Modal (มีผลกับรายการที่กำลังแสดงอยู่ตามตัวกรอง)
function selectAllHosPatients(status) {
  const rightKey = `${currentHosPatientType}:${currentHosPatientPttype}`;
  if (!hosExcludedPatients[rightKey]) {
    hosExcludedPatients[rightKey] = {};
  }

  const targetList = (currentHosFilteredPatientList && currentHosFilteredPatientList.length > 0)
    ? currentHosFilteredPatientList
    : currentHosPatientList;

  targetList.forEach(p => {
    if (p.edhs_status === 'BILLED') return; // ข้ามเคสมีบิล

    if (status) {
      delete hosExcludedPatients[rightKey][p.vn_an];
    } else {
      hosExcludedPatients[rightKey][p.vn_an] = {
        vn_an: p.vn_an,
        hn: p.hn,
        ptname: p.ptname,
        debit: parseFloat(p.debit || 0),
        income: parseFloat(p.income || 0)
      };
    }
  });

  const checkboxes = document.querySelectorAll('.hos-patient-checkbox:not(:disabled)');
  checkboxes.forEach(c => {
    c.checked = status;
    const tr = c.closest('tr');
    if (tr) {
      if (status) tr.classList.remove('hos-row-excluded');
      else tr.classList.add('hos-row-excluded');
    }
  });

  const master = document.getElementById('chkHosPatientSelectAll');
  if (master) master.checked = status;

  updateHosSubSelectionSummary();
  updateHosRightRowDisplay(currentHosPatientType, currentHosPatientPttype);
  updateHosSelectedSummary();
}

// อัปเดตตัวเลขและ Badge สถานะการเลือกใน Toolbar ของ Sub-Modal
function updateHosSubSelectionSummary() {
  const rightKey = `${currentHosPatientType}:${currentHosPatientPttype}`;
  const exMap = (hosExcludedPatients && hosExcludedPatients[rightKey]) ? hosExcludedPatients[rightKey] : {};
  const exKeys = Object.keys(exMap);
  const exCount = exKeys.length;

  let eligibleCount = 0;
  currentHosPatientList.forEach(p => {
    if (p.edhs_status !== 'BILLED') eligibleCount++;
  });

  const selectedCount = Math.max(0, eligibleCount - exCount);

  const selCntEl = document.getElementById('hos_sub_selected_cnt');
  if (selCntEl) selCntEl.textContent = selectedCount.toLocaleString();

  const eligCntEl = document.getElementById('hos_sub_eligible_cnt');
  if (eligCntEl) eligCntEl.textContent = eligibleCount.toLocaleString();

  const exBadge = document.getElementById('hos_sub_excluded_badge');
  const exCntEl = document.getElementById('hos_sub_excluded_cnt');
  if (exBadge && exCntEl) {
    if (exCount > 0) {
      exCntEl.textContent = exCount.toLocaleString();
      exBadge.style.display = 'inline-flex';
    } else {
      exBadge.style.display = 'none';
    }
  }

  // ปรับสถานะ Master Checkbox อ้างอิงตามรายการที่แสดงอยู่ (Filtered/Visible)
  const master = document.getElementById('chkHosPatientSelectAll');
  if (master) {
    const targetList = (currentHosFilteredPatientList && currentHosFilteredPatientList.length > 0)
      ? currentHosFilteredPatientList
      : currentHosPatientList;
    let targetEligible = 0;
    let targetSelected = 0;
    targetList.forEach(p => {
      if (p.edhs_status !== 'BILLED') {
        targetEligible++;
        if (!exMap[p.vn_an]) targetSelected++;
      }
    });
    master.checked = (targetEligible > 0 && targetSelected === targetEligible);
    master.indeterminate = (targetSelected > 0 && targetSelected < targetEligible);
  }
}

// จัดการ Stacking Context ของ Backdrop เมื่อเปิด Sub-Modal ซ้อน Fullscreen Modal
$(document).on('show.bs.modal', '#modalHosPatientPreview', function () {
  setTimeout(function () {
    var backdrops = document.querySelectorAll('.modal-backdrop');
    if (backdrops.length > 1) {
      backdrops[backdrops.length - 1].style.zIndex = '10065';
    }
  }, 20);
});

$(document).on('hidden.bs.modal', '#modalHosPatientPreview', function () {
  if (currentHosPatientType && currentHosPatientPttype) {
    updateHosRightRowDisplay(currentHosPatientType, currentHosPatientPttype);
  }
  updateHosSelectedSummary();
  if ($('#modalDirectDebtorPull').hasClass('show')) {
    document.body.classList.add('modal-open');
  }
});
</script>

<script src="<?= $hos_dp_prefix ?>/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.min.js"></script>
<script src="<?= $hos_dp_prefix ?>/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.th.min.js"></script>
<script>
$(document).ready(function() {
  initHosThaiDatePicker();
});
</script>

