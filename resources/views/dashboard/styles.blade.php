<style>
        body {
            background-color: #fafbfc;
            background-image:
                radial-gradient(at 0% 0%, rgba(234, 179, 8, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(30, 41, 59, 0.04) 0px, transparent 50%);
            background-attachment: fixed;
            color: #1e293b;
        }

        /* Make header bright */
        header.glass-panel {
            background: rgba(255, 255, 255, 0.8) !important;
            border-bottom: 1px solid rgba(234, 179, 8, 0.2) !important;
            backdrop-filter: blur(16px);
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
        }

        header.glass-panel h1 {
            background: linear-gradient(to right, #0f172a, #334155) !important;
            -webkit-background-clip: text !important;
            background-clip: text !important;
            color: transparent !important;
        }

        header.glass-panel p {
            color: #64748b !important;
        }

        header.glass-panel .text-slate-200 {
            color: #1e293b !important;
        }

        header.glass-panel .text-slate-300 {
            color: #475569 !important;
        }

        header.glass-panel .text-slate-400 {
            color: #64748b !important;
        }

        header.glass-panel .text-brand-300 {
            color: #6d28d9 !important;
        }

        header.glass-panel .bg-slate-900\/60 {
            background-color: #f1f5f9 !important;
            border-color: #e2e8f0 !important;
        }

        /* Sidebar remains dark/black */
        aside.dark-sidebar {
            background: #090d16 !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
        }

        /* Mobile Nav remains dark */
        nav.dark-mobile-nav {
            background: rgba(9, 13, 22, 0.95) !important;
            border-top: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        /* Main panel and cards */
        main {
            color: #334155 !important;
        }

        main h2,
        main h3,
        main h4 {
            color: #0f172a !important;
        }

        main p {
            color: #475569 !important;
        }

        .glass-panel:not(header):not(aside):not(nav) {
            background: rgba(255, 255, 255, 0.75) !important;
            backdrop-filter: blur(16px);
            border: 1px solid rgba(234, 179, 8, 0.15) !important;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.02);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(30, 41, 59, 0.08) !important;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.01);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        footer.glass-panel .text-slate-500 {
            color: #475569 !important;
        }

        .glass-card:hover {
            transform: translateY(-2px);
            border-color: rgba(234, 179, 8, 0.5) !important;
            box-shadow: 0 10px 25px -5px rgba(234, 179, 8, 0.15) !important;
        }

        /* Text color overrides inside main container */
        main .text-slate-400 {
            color: #475569 !important;
        }

        main .text-slate-350,
        main .text-slate-550 {
            color: #334155 !important;
        }

        main .text-slate-300 {
            color: #334155 !important;
        }

        main .text-slate-200 {
            color: #1e293b !important;
        }

        main .text-white {
            color: #0f172a !important;
        }

        main .text-emerald-400 {
            color: #059669 !important;
        }

        main .text-amber-400 {
            color: #d97706 !important;
        }

        main .text-violet-400,
        main .text-brand-400,
        main .text-brand-300,
        main .text-violet-300 {
            color: #6d28d9 !important;
        }

        main .text-blue-400 {
            color: #2563eb !important;
        }

        main .text-rose-400 {
            color: #e11d48 !important;
        }

        main .bg-slate-900,
        main .bg-slate-900\/40,
        main .bg-slate-950,
        main .bg-slate-900\/30,
        main .bg-slate-900\/60,
        main .bg-slate-850,
        main .bg-slate-800 {
            background-color: rgba(241, 245, 249, 0.7) !important;
            border-color: rgba(226, 232, 240, 0.8) !important;
        }

        /* Tables styling */
        table th {
            color: #475569 !important;
            border-bottom: 1px solid rgba(30, 41, 59, 0.1) !important;
        }

        table td {
            color: #334155 !important;
            border-bottom: 1px solid rgba(30, 41, 59, 0.05) !important;
        }

        tbody tr:hover {
            background-color: rgba(234, 179, 8, 0.04) !important;
        }

        /* Inputs & selects styling */
        input[type="text"],
        input[type="number"],
        input[type="date"],
        input[type="time"],
        select {
            background-color: #ffffff !important;
            border: 1px solid rgba(30, 41, 59, 0.15) !important;
            color: #0f172a !important;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        input[type="date"]:focus,
        input[type="time"]:focus,
        select:focus {
            border-color: #eab308 !important;
            box-shadow: 0 0 0 1px #eab308 !important;
        }

        /* Modals styling */
        #employee-modal>div,
        #shift-modal>div {
            background: #ffffff !important;
            border: 1px solid rgba(234, 179, 8, 0.25) !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        #employee-modal h4,
        #shift-modal h4 {
            color: #0f172a !important;
        }

        #employee-modal p,
        #shift-modal p {
            color: #64748b !important;
        }

        #employee-modal label,
        #shift-modal label {
            color: #475569 !important;
        }

        #employee-modal input,
        #employee-modal select,
        #shift-modal input,
        #shift-modal select {
            background-color: #f8fafc !important;
            border: 1px solid rgba(30, 41, 59, 0.12) !important;
            color: #0f172a !important;
        }

        #employee-modal input:focus,
        #employee-modal select:focus,
        #shift-modal input:focus,
        #shift-modal select:focus {
            border-color: #eab308 !important;
            box-shadow: 0 0 0 1px #eab308 !important;
        }

        /* Scrollbar */
        .custom-scrollbar {
            scrollbar-color: rgba(234, 179, 8, 0.3) rgba(30, 41, 59, 0.05);
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(30, 41, 59, 0.05) !important;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(234, 179, 8, 0.3) !important;
            border-radius: 9999px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(234, 179, 8, 0.6) !important;
        }
    </style>
