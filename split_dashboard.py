import os

def split_file():
    filepath = "resources/views/dashboard.blade.php"
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()

    # Define the sections and their bounds
    sections = [
        {"name": "header", "start": "<!-- Top Navigation Header -->", "end": "<!-- Global Alert Banner -->", "file": "dashboard/header.blade.php"},
        {"name": "sidebar", "start": "<!-- Sidebar Navigation -->", "end": "<!-- Main Content Area -->", "file": "dashboard/sidebar.blade.php"},
        {"name": "dashboard_tab", "start": "<!-- ----------------- 1. DASHBOARD VIEW ----------------- -->", "end": "<!-- ----------------- 2. EMPLOYEES VIEW ----------------- -->", "file": "dashboard/tabs/dashboard.blade.php"},
        {"name": "employees_tab", "start": "<!-- ----------------- 2. EMPLOYEES VIEW ----------------- -->", "end": "<!-- ----------------- 3. SHIFTS VIEW (UNIFIED) ----------------- -->", "file": "dashboard/tabs/employees.blade.php"},
        {"name": "shifts_tab", "start": "<!-- ----------------- 3. SHIFTS VIEW (UNIFIED) ----------------- -->", "end": "<!-- ----------------- 4. TIMEKEEPING VIEW ----------------- -->", "file": "dashboard/tabs/shifts.blade.php"},
        {"name": "timekeeping_tab", "start": "<!-- ----------------- 4. TIMEKEEPING VIEW ----------------- -->", "end": "<!-- ----------------- 5. PAYROLL VIEW ----------------- -->", "file": "dashboard/tabs/timekeeping.blade.php"},
        {"name": "payroll_tab", "start": "<!-- ----------------- 5. PAYROLL VIEW ----------------- -->", "end": "<!-- ----------------- 6. REPORTS VIEW ----------------- -->", "file": "dashboard/tabs/payroll.blade.php"},
        {"name": "reports_tab", "start": "<!-- ----------------- 6. REPORTS VIEW ----------------- -->", "end": "<!-- ----------------- 7. PERMISSIONS VIEW ----------------- -->", "file": "dashboard/tabs/reports.blade.php"},
        {"name": "permissions_tab", "start": "<!-- ----------------- 7. PERMISSIONS VIEW ----------------- -->", "end": "<!-- ----------------- 8. SYSTEM LOGS VIEW ----------------- -->", "file": "dashboard/tabs/permissions.blade.php"},
        {"name": "systemlogs_tab", "start": "<!-- ----------------- 8. SYSTEM LOGS VIEW ----------------- -->", "end": "<!-- ----------------- 9. SETTINGS VIEW ----------------- -->", "file": "dashboard/tabs/systemlogs.blade.php"},
        {"name": "settings_tab", "start": "<!-- ----------------- 9. SETTINGS VIEW ----------------- -->", "end": "<!-- Footer Copyright -->", "file": "dashboard/tabs/settings.blade.php"},
        {"name": "employee_modal", "start": "<!-- ----------------- ADD/EDIT EMPLOYEE MODAL ----------------- -->", "end": "<!-- ----------------- ADD SHIFT MODAL ----------------- -->", "file": "dashboard/modals/employee-modal.blade.php"},
        {"name": "shift_modal", "start": "<!-- ----------------- ADD SHIFT MODAL ----------------- -->", "end": "<!-- ----------------- REGISTER SHIFT MODAL ----------------- -->", "file": "dashboard/modals/shift-modal.blade.php"},
        {"name": "register_shift_modal", "start": "<!-- ----------------- REGISTER SHIFT MODAL ----------------- -->", "end": "<!-- ----------------- EDIT SHIFT EMPLOYEE MODAL ----------------- -->", "file": "dashboard/modals/register-shift-modal.blade.php"},
        {"name": "edit_shift_employee_modal", "start": "<!-- ----------------- EDIT SHIFT EMPLOYEE MODAL ----------------- -->", "end": "<!-- ----------------- PAYROLL ADJUSTMENT MODAL ----------------- -->", "file": "dashboard/modals/edit-shift-employee-modal.blade.php"},
        {"name": "payroll_adjustment_modal", "start": "<!-- ----------------- PAYROLL ADJUSTMENT MODAL ----------------- -->", "end": "<!-- ----------------- PAYSLIP MODAL ----------------- -->", "file": "dashboard/modals/payroll-adjustment-modal.blade.php"},
        {"name": "payslip_modal", "start": "<!-- ----------------- PAYSLIP MODAL ----------------- -->", "end": "<!-- ----------------- JAVASCRIPT APP ENGINE ----------------- -->", "file": "dashboard/modals/payslip-modal.blade.php"},
        {"name": "scripts", "start": "<!-- ----------------- JAVASCRIPT APP ENGINE ----------------- -->", "end": "</body>", "file": "dashboard/scripts.blade.php"}
    ]

    new_content = content
    for sec in sections:
        start_idx = new_content.find(sec['start'])
        end_idx = new_content.find(sec['end'], start_idx)
        
        if start_idx != -1 and end_idx != -1:
            chunk = new_content[start_idx:end_idx].strip()
            
            # Create directories if not exist
            os.makedirs(os.path.dirname(f"resources/views/{sec['file']}"), exist_ok=True)
            
            with open(f"resources/views/{sec['file']}", "w", encoding='utf-8') as f:
                f.write(chunk + "\n")
            
            # Replace the chunk with an @include statement in the main content
            include_stmt = f"    @include('{sec['file'].replace('/', '.').replace('.blade.php', '')}')\n"
            new_content = new_content[:start_idx] + include_stmt + new_content[end_idx:]
            
        else:
            print(f"Warning: Could not find boundaries for {sec['name']}")

    # Finally, let's extract the <style> tag into dashboard/styles.blade.php
    style_start = new_content.find("<style>")
    style_end = new_content.find("</style>") + len("</style>")
    if style_start != -1 and style_end != -1:
        style_chunk = new_content[style_start:style_end]
        with open("resources/views/dashboard/styles.blade.php", "w", encoding='utf-8') as f:
            f.write(style_chunk + "\n")
        new_content = new_content[:style_start] + "    @include('dashboard.styles')\n" + new_content[style_end:]

    with open(filepath, "w", encoding='utf-8') as f:
        f.write(new_content)
    
    print("Dashboard split completed.")

if __name__ == "__main__":
    split_file()
