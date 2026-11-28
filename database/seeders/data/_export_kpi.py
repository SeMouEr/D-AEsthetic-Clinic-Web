#!/usr/bin/env python3
# -*- coding: utf-8 -*-

"""
Skrip Ekspor KPI Excel ke JSON Seed
File: database/seeders/data/_export_kpi.py
Membaca 'KPI_DAesthetic_Clinic (1).xlsx' dan mengekstrak seluruh parameter,
indikator, target, distribusi, reward, dan setting ke dalam database/seeders/data/kpi_seed.json
"""

import os
import json
import openpyxl

EXCEL_FILE = "KPI_DAesthetic_Clinic (1).xlsx"
OUTPUT_JSON = os.path.join(os.path.dirname(__file__), "kpi_seed.json")

def clean_str(val):
    if val is None:
        return None
    s = str(val).strip()
    return s if s else None

def parse_float(val, default=0.0):
    if val is None:
        return default
    try:
        return float(val)
    except:
        return default

def is_example_text(text):
    if not text:
        return False
    t = str(text).upper()
    return "CONTOH" in t or "ASUMSI" in t

def main():
    print(f"Loading Excel file: {EXCEL_FILE}")
    # Load formula workbook and cached-value workbook
    wb_formula = openpyxl.load_workbook(EXCEL_FILE, data_only=False)
    wb_values = openpyxl.load_workbook(EXCEL_FILE, data_only=True)

    data = {
        "settings": {
            "brand_name": "D'Aesthetic Clinic by dr. Eny",
            "owner_real_name": "dr. Ummi Hani",
            "city": "Batam",
            "cap_max_achievement": 1.20,
            "threshold_almost_achieved": 0.85,
            "threshold_needs_attention": 0.70,
            "min_unit_score_for_bonus": 1.00,
        },
        "period": {
            "year": 2027,
            "active_quarter": 1,
            "status": "berjalan",
            "parameters": {}
        },
        "units": [],
        "clinic_indicators": [],
        "unit_indicators": [],
        "individual_indicators": {
            "non_medis": [],
            "perawat_bidan": []
        },
        "distribution_shares": [],
        "beautician_distribution": {},
        "reward": {
            "parameters": {},
            "positions": [],
            "rules": []
        }
    }

    # 1. PARSE ASUMSI
    ws_asumsi_f = wb_formula["Asumsi"]
    ws_asumsi_v = wb_values["Asumsi"]
    
    data["period"]["parameters"] = {
        "year": 2027,
        "revenue_last_year_million": parse_float(ws_asumsi_v["B9"].value),
        "target_revenue_q1_million": parse_float(ws_asumsi_v["B10"].value),
        "target_revenue_growth_per_quarter": parse_float(ws_asumsi_v["B11"].value),
        "visits_last_year": int(parse_float(ws_asumsi_v["B12"].value)),
        "target_visits_growth": parse_float(ws_asumsi_v["B13"].value),
        "new_patients_last_year": int(parse_float(ws_asumsi_v["B14"].value)),
        "target_new_patients_growth": parse_float(ws_asumsi_v["B15"].value),
        "active_quarter": int(parse_float(ws_asumsi_v["B16"].value)),
        "cumulative_share_q1": parse_float(ws_asumsi_v["B18"].value),
        "cumulative_share_q2": parse_float(ws_asumsi_v["B19"].value),
        "cumulative_share_q3": parse_float(ws_asumsi_v["B20"].value),
        "cumulative_share_q4": parse_float(ws_asumsi_v["B21"].value),
        "is_example": True,
        "note": "Angka pendapatan, kunjungan, dan pasien baru tahun lalu adalah CONTOH — wajib disesuaikan dengan realisasi klinik."
    }

    # 2. PARSE UNITS MASTER & DUTIES
    unit_defs = [
        ("U1", "Layanan Medis", "Koordinator Layanan Medis", "U1 Layanan Medis", False),
        ("U2", "Beautician / Terapis", "Kepala Beautician", "U2 Beautician", True),
        ("U3", "Front Office & Kasir", "Kepala Front Office", "U3 Front Office", False),
        ("U4", "Marketing & CS Online", "Koordinator Marketing", "U4 Marketing", False),
        ("U5", "Farmasi & Gudang", "Penanggung Jawab Farmasi", "U5 Farmasi", False),
        ("U6", "Keuangan, SDM & Umum", "Kepala Keuangan & Umum", "U6 Keuangan & Umum", False),
    ]

    for sort_idx, (code, name, head_title, sheet_name, has_indiv) in enumerate(unit_defs, 1):
        ws_f = wb_formula[sheet_name]
        duties = []
        # Find duties section
        start_reading = False
        for r in range(25, ws_f.max_row + 1):
            val_a = clean_str(ws_f.cell(r, 1).value)
            val_b = clean_str(ws_f.cell(r, 2).value)
            
            if (val_a and "tugas dan tanggung jawab" in str(val_a).lower()) or (val_b and "tugas dan tanggung jawab" in str(val_b).lower()):
                start_reading = True
                continue
            if start_reading and val_a and len(val_a) <= 3 and val_a.endswith(('.', ')')):
                if val_b:
                    # Clean up trailing semicolons
                    duty_text = val_b.rstrip(';.,').strip()
                    duties.append(duty_text)
            elif start_reading and not val_a and val_b and len(duties) > 0:
                # Continuation line
                duties[-1] += " " + val_b.rstrip(';.,').strip()

        # Deduplicate & clean duties for U2
        if code == "U2":
            cleaned_duties = []
            for d in duties:
                # Deduplicate identical starting text
                if not any(d.lower() == x.lower() or (len(d) > 30 and d[:30].lower() == x[:30].lower()) for x in cleaned_duties):
                    cleaned_duties.append(d)
            duties = cleaned_duties

        data["units"].append({
            "code": code,
            "name": name,
            "head_title": head_title,
            "has_individuals": has_indiv,
            "sort_order": sort_idx,
            "duties": duties
        })

    # 3. PARSE KPI KLINIK (28 INDIKATOR)
    ws_kpi_f = wb_formula["KPI Klinik"]
    ws_kpi_v = wb_values["KPI Klinik"]

    current_perspective = "Finansial"
    perspective_map = {
        "FINANSIAL": "Finansial",
        "PELANGGAN & PEMASARAN": "Pelanggan & Pemasaran",
        "MUTU, KESELAMATAN & PROSES": "Mutu, Keselamatan & Proses",
        "SDM & PENGEMBANGAN": "SDM & Pengembangan"
    }

    for row in range(9, 41):
        cat_cell = clean_str(ws_kpi_f.cell(row, 2).value)
        num_cell = ws_kpi_f.cell(row, 1).value

        if cat_cell and cat_cell.upper() in perspective_map:
            current_perspective = perspective_map[cat_cell.upper()]
            continue

        if num_cell is not None and isinstance(num_cell, (int, float)):
            num = int(num_cell)
            name = clean_str(ws_kpi_f.cell(row, 2).value)
            source = clean_str(ws_kpi_f.cell(row, 3).value)
            uom = clean_str(ws_kpi_f.cell(row, 4).value)
            nature = clean_str(ws_kpi_f.cell(row, 5).value) # Kumulatif / Per Periode
            
            # Target TW I - IV
            targets = []
            target_modes = []
            for col_idx in range(6, 10):
                f_val = str(ws_kpi_f.cell(row, col_idx).value or "")
                v_val = ws_kpi_v.cell(row, col_idx).value
                
                if "Asumsi!" in f_val:
                    target_modes.append("derived")
                else:
                    target_modes.append("manual")
                targets.append(round(parse_float(v_val), 4))

            direction = clean_str(ws_kpi_f.cell(row, 10).value) # Higher / Lower
            weight = round(parse_float(ws_kpi_v.cell(row, 11).value), 4)
            support_units = clean_str(ws_kpi_f.cell(row, 12).value)
            explanation = clean_str(ws_kpi_f.cell(row, 13).value)

            # Check if summable to clinic from unit realisations
            is_summable = num in [1, 8, 9, 15, 28]

            data["clinic_indicators"].append({
                "number": num,
                "perspective": current_perspective,
                "name": name,
                "source": source,
                "uom": uom,
                "nature": nature,
                "direction": direction,
                "weight": weight,
                "support_units": support_units,
                "explanation": explanation,
                "targets": targets,
                "target_modes": target_modes,
                "is_summable_from_units": is_summable,
                "is_example": is_example_text(explanation)
            })

    # 4. PARSE UNIT INDICATORS (U1 s.d. U6)
    for code, name, head_title, sheet_name, _ in unit_defs:
        ws_f = wb_formula[sheet_name]
        ws_v = wb_values[sheet_name]
        
        current_persp = "Finansial"
        unit_indics = []

        for row in range(9, 28):
            cell_b = clean_str(ws_f.cell(row, 2).value)
            cell_a = ws_f.cell(row, 1).value

            if cell_b and cell_b.upper() in perspective_map:
                current_persp = perspective_map[cell_b.upper()]
                continue
            if cell_a is None and any("TOTAL" in str(ws_f.cell(row, c).value or "").upper() for c in range(1, 15)):
                break

            if cell_a is not None and isinstance(cell_a, (int, float)):
                num = int(cell_a)
                ind_name = cell_b
                supports_kpi = ws_f.cell(row, 3).value
                # Parse supports_kpi to list of ints
                supports_kpi_list = []
                if supports_kpi:
                    for part in str(supports_kpi).split(','):
                        part = part.strip()
                        if part.isdigit():
                            supports_kpi_list.append(int(part))

                source = clean_str(ws_f.cell(row, 4).value)
                uom = clean_str(ws_f.cell(row, 5).value)
                nature = clean_str(ws_f.cell(row, 6).value)

                targets = []
                target_modes = []
                link_kpi_numbers = []

                for col_idx in range(7, 11):
                    f_val = str(ws_f.cell(row, col_idx).value or "")
                    v_val = ws_v.cell(row, col_idx).value

                    if "Distribusi KPI" in f_val:
                        target_modes.append("share")
                        link_kpi_numbers.append(None)
                    elif "KPI Klinik" in f_val:
                        target_modes.append("link")
                        # Try to detect which clinic indicator row
                        link_kpi_numbers.append(supports_kpi_list[0] if supports_kpi_list else None)
                    else:
                        target_modes.append("manual")
                        link_kpi_numbers.append(None)

                    targets.append(round(parse_float(v_val), 4) if v_val is not None else None)

                direction = clean_str(ws_f.cell(row, 11).value)
                weight = round(parse_float(ws_v.cell(row, 12).value), 4)
                explanation = clean_str(ws_f.cell(row, 13).value)

                # Special mutual group flag
                mutual_group = None
                if code in ("U3", "U4"):
                    if any(x in ind_name.lower() for x in ["pendapatan", "penjualan online"]):
                        mutual_group = "revenue"
                    elif "pasien baru" in ind_name.lower():
                        mutual_group = "new_patients"
                    elif "ulasan" in ind_name.lower():
                        mutual_group = "google_reviews"

                # Aggregation mode for U2
                aggregation = "manual"
                if code == "U2":
                    if uom in ["Juta Rp", "Kunjungan", "Kasus"]:
                        aggregation = "sum"
                    elif uom in ["%", "Tindakan/hari"]:
                        aggregation = "avg"

                unit_indics.append({
                    "unit_code": code,
                    "number": num,
                    "perspective": current_persp,
                    "name": ind_name,
                    "supports_clinic_kpi": supports_kpi_list,
                    "source": source,
                    "uom": uom,
                    "nature": nature,
                    "direction": direction,
                    "weight": weight,
                    "explanation": explanation,
                    "targets": targets,
                    "target_modes": target_modes,
                    "mutual_group": mutual_group,
                    "aggregation": aggregation,
                    "is_example": is_example_text(explanation)
                })

        data["unit_indicators"].extend(unit_indics)

    # 5. PARSE BEAUTICIAN INDIVIDUAL INDICATORS (U2.1 Beautician 1)
    ws_u21_f = wb_formula["U2.1 Beautician 1"]
    ws_u21_v = wb_values["U2.1 Beautician 1"]
    ws_dist_v = wb_values["Distribusi KPI"]

    # Table of weights in Distribusi KPI: rows 90 to 101
    # Col C: Non-medis, Col D: Perawat/Bidan
    indiv_weights_non_medis = {}
    indiv_weights_perawat = {}
    for r in range(90, 102):
        ind_lbl = clean_str(ws_dist_v.cell(r, 1).value)
        w_nm = parse_float(ws_dist_v.cell(r, 3).value)
        w_pb = parse_float(ws_dist_v.cell(r, 4).value)
        if ind_lbl:
            indiv_weights_non_medis[ind_lbl.lower()] = round(w_nm, 4)
            indiv_weights_perawat[ind_lbl.lower()] = round(w_pb, 4)

    curr_persp = "Finansial"
    for row in range(9, 26):
        cell_b = clean_str(ws_u21_f.cell(row, 2).value)
        cell_a = ws_u21_f.cell(row, 1).value

        if cell_b and cell_b.upper() in perspective_map:
            curr_persp = perspective_map[cell_b.upper()]
            continue
        if cell_a is None and any("TOTAL" in str(ws_u21_f.cell(row, c).value or "").upper() for c in range(1, 15)):
            break

        if cell_a is not None and isinstance(cell_a, (int, float)):
            num = int(cell_a)
            ind_name = cell_b
            supports_kpi = ws_u21_f.cell(row, 3).value
            supports_kpi_list = []
            if supports_kpi:
                for part in str(supports_kpi).split(','):
                    part = part.strip()
                    if part.isdigit():
                        supports_kpi_list.append(int(part))

            source = clean_str(ws_u21_f.cell(row, 4).value)
            uom = clean_str(ws_u21_f.cell(row, 5).value)
            nature = clean_str(ws_u21_f.cell(row, 6).value)
            direction = clean_str(ws_u21_f.cell(row, 11).value)
            explanation = clean_str(ws_u21_f.cell(row, 13).value)

            # Targets and modes
            targets = []
            target_modes = []
            for col_idx in range(7, 11):
                f_val = str(ws_u21_f.cell(row, col_idx).value or "")
                v_val = ws_u21_v.cell(row, col_idx).value
                if "Distribusi KPI" in f_val:
                    target_modes.append("share")
                elif "U2 Beautician" in f_val:
                    target_modes.append("link_unit")
                else:
                    target_modes.append("manual")
                targets.append(round(parse_float(v_val), 4) if v_val is not None else None)

            # Get weights
            key_name = ind_name.lower().strip()
            # Match with distrib table
            matched_w_nm = 0.0
            matched_w_pb = 0.0
            for k, v in indiv_weights_non_medis.items():
                if k in key_name or key_name in k:
                    matched_w_nm = v
                    matched_w_pb = indiv_weights_perawat[k]
                    break

            base_item = {
                "number": num,
                "perspective": curr_persp,
                "name": ind_name,
                "supports_clinic_kpi": supports_kpi_list,
                "source": source,
                "uom": uom,
                "nature": nature,
                "direction": direction,
                "explanation": explanation,
                "target_modes": target_modes,
                "is_example": is_example_text(explanation)
            }

            # Non-medis version
            item_nm = dict(base_item)
            item_nm["weight"] = matched_w_nm
            item_nm["targets"] = [None, None, None, None] if matched_w_nm == 0.0 else targets
            item_nm["qualification_scope"] = "non_medis"
            data["individual_indicators"]["non_medis"].append(item_nm)

            # Perawat/Bidan version
            item_pb = dict(base_item)
            item_pb["weight"] = matched_w_pb
            item_pb["targets"] = targets
            item_pb["qualification_scope"] = "perawat_bidan"
            data["individual_indicators"]["perawat_bidan"].append(item_pb)

    # 6. PARSE DISTRIBUTION SHARES (Distribusi KPI Sheet)
    data["distribution_shares"] = [
        {
            "clinic_kpi_number": 1,
            "clinic_kpi_name": "Pendapatan Total Klinik",
            "uom": "Juta Rp",
            "shares": [
                {"unit_code": "U1", "unit_indicator_number": 1, "share_percent": 0.25, "is_remainder": False},
                {"unit_code": "U2", "unit_indicator_number": 1, "share_percent": 0.25, "is_remainder": False, "note": "Treatment Beautician"},
                {"unit_code": "U2", "unit_indicator_number": 2, "share_percent": 0.10, "is_remainder": False, "note": "Tindakan Infus"},
                {"unit_code": "U3", "unit_indicator_number": 1, "share_percent": 0.15, "is_remainder": False},
                {"unit_code": "U4", "unit_indicator_number": 1, "share_percent": None, "is_remainder": True, "note": "Sisa target klinik"}
            ]
        },
        {
            "clinic_kpi_number": 8,
            "clinic_kpi_name": "Jumlah Kunjungan Pasien",
            "uom": "Kunjungan",
            "shares": [
                {"unit_code": "U1", "unit_indicator_number": 2, "share_percent": 0.40, "is_remainder": False},
                {"unit_code": "U2", "unit_indicator_number": 5, "share_percent": None, "is_remainder": True}
            ]
        },
        {
            "clinic_kpi_number": 9,
            "clinic_kpi_name": "Jumlah Pasien Baru",
            "uom": "Orang",
            "shares": [
                {"unit_code": "U3", "unit_indicator_number": 5, "share_percent": 0.40, "is_remainder": False},
                {"unit_code": "U4", "unit_indicator_number": 3, "share_percent": None, "is_remainder": True}
            ]
        },
        {
            "clinic_kpi_number": 15,
            "clinic_kpi_name": "Ulasan Baru di Google",
            "uom": "Ulasan",
            "shares": [
                {"unit_code": "U3", "unit_indicator_number": 8, "share_percent": 0.50, "is_remainder": False},
                {"unit_code": "U4", "unit_indicator_number": 8, "share_percent": None, "is_remainder": True}
            ]
        },
        {
            "clinic_kpi_number": 28,
            "clinic_kpi_name": "Layanan/Treatment Baru Diluncurkan",
            "uom": "Jumlah",
            "shares": [
                {"unit_code": "U1", "unit_indicator_number": 9, "manual_targets": [0, 1, 1, 1]},
                {"unit_code": "U2", "unit_indicator_number": 13, "manual_targets": [0, 0, 0, 1]}
            ]
        }
    ]

    # Beautician target allocation factors
    data["beautician_distribution"] = {
        "treatment_target_factor_perawat_bidan": 0.90,
        "treatment_target_factor_non_medis": 1.00,
        "infus_target_weight_perawat_bidan": 1.00,
        "infus_target_weight_non_medis": 0.00,
        "note": "Perawat/Bidan mendapat faktor 0.9 untuk treatment agar beban seimbang dengan target tindakan infus."
    }

    # 7. PARSE REWARD SHEET
    ws_rew_v = wb_values["Reward"]
    
    data["reward"]["parameters"] = {
        "bonus_percent_revenue": parse_float(ws_rew_v["D5"].value, 0.02),
        "bonus_percent_excess": parse_float(ws_rew_v["D6"].value, 0.10),
        "min_unit_score": parse_float(ws_rew_v["D7"].value, 1.00),
        "partial_share_factor": parse_float(ws_rew_v["D8"].value, 0.50),
        "predicate_factors": {
            "Sangat Baik": 1.00,
            "Baik": 0.75,
            "Cukup": 0.50,
            "Kurang": 0.00
        }
    }

    # Reward positions
    positions = [
        {"code": "DOKTER", "title": "Dokter Pelaksana", "unit_code": "U1", "qualification": None, "allowance_cap_idr": 3000000, "bonus_points": 3.0},
        {"code": "BEAUTICIAN_NM", "title": "Beautician (Non-medis)", "unit_code": "U2", "qualification": "non_medis", "allowance_cap_idr": 1500000, "bonus_points": 2.0},
        {"code": "BEAUTICIAN_PB", "title": "Beautician (Perawat/Bidan)", "unit_code": "U2", "qualification": "perawat_bidan", "allowance_cap_idr": 2250000, "bonus_points": 2.5},
        {"code": "FRONT_OFFICE", "title": "Admin Front Office & Kasir", "unit_code": "U3", "qualification": None, "allowance_cap_idr": 1000000, "bonus_points": 1.5},
        {"code": "MARKETING", "title": "Marketing & CS Online", "unit_code": "U4", "qualification": None, "allowance_cap_idr": 1500000, "bonus_points": 2.0},
        {"code": "FARMASI", "title": "Staf Farmasi & Gudang", "unit_code": "U5", "qualification": None, "allowance_cap_idr": 1000000, "bonus_points": 1.5},
        {"code": "KEUANGAN", "title": "Staf Keuangan, SDM & Umum", "unit_code": "U6", "qualification": None, "allowance_cap_idr": 1000000, "bonus_points": 1.5},
    ]
    data["reward"]["positions"] = positions

    # Rules
    data["reward"]["rules"] = [
        "Penilaian dan pembayaran reward dilakukan per triwulan setelah laporan KPI ditetapkan oleh Dokter Penanggung Jawab.",
        "Tunjangan kinerja dibayar sesuai predikat masing-masing, walaupun target klinik belum tercapai.",
        "Bonus tim cair penuh jika pendapatan klinik mencapai target DAN semua unit mencapai skor minimal; cair sebagian jika hanya pendapatan yang tercapai; tidak cair jika pendapatan di bawah target.",
        "Karyawan dengan predikat 'Kurang' tidak mendapat tunjangan kinerja maupun bagian bonus tim.",
        "Beautician Perawat/Bidan yang mengalami KTD pada tindakan infus di triwulan dinilai otomatis kehilangan tunjangan kinerja dan bagian bonus tim (faktor = 0).",
        "Disarankan: unit yang mengalami KTD serius atau pelanggaran SOP berat pada triwulan tersebut kehilangan hak bonus tim, setelah ditinjau Dokter Penanggung Jawab.",
        "Plafon, poin, dan persentase bonus adalah CONTOH dan perlu ditetapkan pemilik klinik sesuai kemampuan keuangan."
    ]

    # Write out JSON
    os.makedirs(os.path.dirname(OUTPUT_JSON), exist_ok=True)
    with open(OUTPUT_JSON, "w", encoding="utf-8") as f:
        json.dump(data, f, indent=2, ensure_ascii=False)

    print(f"JSON export successfully written to: {OUTPUT_JSON}")

    # 8. VALIDATION CHECKS
    print("\n" + "="*50)
    print("VALIDATION OF EXPORTED KPI SEED DATA")
    print("="*50)

    # 8.1 Count check
    counts = {
        "Klinik": len(data["clinic_indicators"]),
        "U1 Layanan Medis": len([x for x in data["unit_indicators"] if x["unit_code"] == "U1"]),
        "U2 Beautician (unit)": len([x for x in data["unit_indicators"] if x["unit_code"] == "U2"]),
        "U2 Individu (Non-medis)": len(data["individual_indicators"]["non_medis"]),
        "U2 Individu (Perawat/Bidan)": len(data["individual_indicators"]["perawat_bidan"]),
        "U3 Front Office": len([x for x in data["unit_indicators"] if x["unit_code"] == "U3"]),
        "U4 Marketing": len([x for x in data["unit_indicators"] if x["unit_code"] == "U4"]),
        "U5 Farmasi": len([x for x in data["unit_indicators"] if x["unit_code"] == "U5"]),
        "U6 Keuangan & Umum": len([x for x in data["unit_indicators"] if x["unit_code"] == "U6"]),
    }

    expected_counts = {
        "Klinik": 28,
        "U1 Layanan Medis": 9,
        "U2 Beautician (unit)": 13,
        "U2 Individu (Non-medis)": 12,
        "U2 Individu (Perawat/Bidan)": 12,
        "U3 Front Office": 13,
        "U4 Marketing": 9,
        "U5 Farmasi": 6,
        "U6 Keuangan & Umum": 8,
    }

    print("\n1. JUMLAH INDIKATOR:")
    count_ok = True
    for k, expected in expected_counts.items():
        actual = counts[k]
        status = "OK" if actual == expected else f"MISMATCH (got {actual}, expected {expected})"
        if actual != expected:
            count_ok = False
        print(f"   - {k:28}: {actual:2d} (expected {expected:2d}) -> {status}")

    # 8.2 Weights sum check
    weights = {
        "Klinik": sum(x["weight"] for x in data["clinic_indicators"]),
        "U1 Layanan Medis": sum(x["weight"] for x in data["unit_indicators"] if x["unit_code"] == "U1"),
        "U2 Beautician (unit)": sum(x["weight"] for x in data["unit_indicators"] if x["unit_code"] == "U2"),
        "U2 Individu (Non-medis)": sum(x["weight"] for x in data["individual_indicators"]["non_medis"]),
        "U2 Individu (Perawat/Bidan)": sum(x["weight"] for x in data["individual_indicators"]["perawat_bidan"]),
        "U3 Front Office": sum(x["weight"] for x in data["unit_indicators"] if x["unit_code"] == "U3"),
        "U4 Marketing": sum(x["weight"] for x in data["unit_indicators"] if x["unit_code"] == "U4"),
        "U5 Farmasi": sum(x["weight"] for x in data["unit_indicators"] if x["unit_code"] == "U5"),
        "U6 Keuangan & Umum": sum(x["weight"] for x in data["unit_indicators"] if x["unit_code"] == "U6"),
    }

    print("\n2. TOTAL BOBOT (HARUS 100% / 1.0000):")
    weight_ok = True
    for k, total in weights.items():
        rounded = round(total, 4)
        status = "OK (100%)" if rounded == 1.0000 else f"ERROR: {rounded}"
        if rounded != 1.0000:
            weight_ok = False
        print(f"   - {k:28}: {rounded:.4f} -> {status}")

    # 8.3 Clinic perspectives subtotal check
    persp_subtotals = {}
    for x in data["clinic_indicators"]:
        p = x["perspective"]
        persp_subtotals[p] = round(persp_subtotals.get(p, 0.0) + x["weight"], 4)

    expected_subtotals = {
        "Finansial": 0.32,
        "Pelanggan & Pemasaran": 0.35,
        "Mutu, Keselamatan & Proses": 0.24,
        "SDM & Pengembangan": 0.09
    }

    print("\n3. SUBTOTAL BOBOT PERSPEKTIF KLINIK:")
    persp_ok = True
    for p, exp in expected_subtotals.items():
        actual = persp_subtotals.get(p, 0.0)
        status = "OK" if actual == exp else f"MISMATCH ({actual} vs {exp})"
        if actual != exp:
            persp_ok = False
        print(f"   - {p:28}: {actual:.2f} (expected {exp:.2f}) -> {status}")

    if count_ok and weight_ok and persp_ok:
        print("\n>>> SEMUA VALIDASI 100% MATCH DENGAN DOKUMEN RENCANA (BAGIAN 1.2) <<<\n")
    else:
        print("\n>>> PERINGATAN: TERDAPAT KETIDAKSESUAIAN PADA VALIDASI! <<<\n")

if __name__ == "__main__":
    main()
