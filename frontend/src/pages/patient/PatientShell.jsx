import { LayoutDashboard, Activity, DollarSign, LogOut, Stethoscope, Menu, X } from "lucide-react"
import { useAuth } from "../../api/AuthContext"
import { useState, useEffect } from "react"

const NAV = [
  { id: "dashboard", label: "بوابتي", icon: LayoutDashboard },
  { id: "my-reports", label: "تقاريري", icon: Activity },
  { id: "my-invoices", label: "فواتيري", icon: DollarSign },
]

export default function PatientShell({ page, onNav, children }) {
  const { user, logout } = useAuth()
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const [isMobile, setIsMobile] = useState(false)

  useEffect(() => {
    const checkMobile = () => {
      setIsMobile(window.innerWidth < 640)
      if (window.innerWidth >= 640) {
        setSidebarOpen(false)
      }
    }

    checkMobile()
    window.addEventListener("resize", checkMobile)
    return () => window.removeEventListener("resize", checkMobile)
  }, [])

  const toggleSidebar = () => setSidebarOpen(!sidebarOpen)

  return (
    <div dir="rtl" className="min-h-screen bg-background" style={{ fontFamily: "Tajawal, sans-serif" }}>
      {/* Overlay for mobile sidebar */}
      {isMobile && sidebarOpen && (
        <div
          className="fixed inset-0 bg-black/50 z-40 sm:hidden transition-opacity"
          onClick={toggleSidebar}
        />
      )}

      {/* Mobile Sidebar Drawer */}
      {isMobile && (
        <aside
          className={`
            fixed inset-y-0 right-0 z-50 w-72 bg-white shadow-2xl
            transform transition-transform duration-300 ease-in-out
            ${sidebarOpen ? "translate-x-0" : "translate-x-full"}
          `}
        >
          <div className="flex flex-col h-full">
            {/* Sidebar Header */}
            <div className="flex items-center justify-between p-5 border-b border-border/50">
              <div className="flex items-center gap-2.5">
                <div className="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" style={{ background: "#1C4A5E" }}>
                  <Stethoscope size={18} color="#B8850A" />
                </div>
                <p className="font-bold text-foreground" style={{ fontFamily: "Cairo, sans-serif" }}>Lora Clinic</p>
              </div>
              <button
                onClick={toggleSidebar}
                className="p-2 rounded-lg hover:bg-muted transition-colors"
                aria-label="إغلاق القائمة"
              >
                <X size={20} />
              </button>
            </div>

            {/* User Info */}
            <div className="p-5 border-b border-border/50">
              <p className="text-sm font-semibold text-foreground mb-1">{user?.name}</p>
              <p className="text-xs text-muted-foreground">{user?.email}</p>
            </div>

            {/* Navigation */}
            <nav className="flex-1 p-4 overflow-y-auto">
              <div className="space-y-1">
                {NAV.map(({ id, label, icon: Icon }) => (
                  <button
                    key={id}
                    onClick={() => {
                      onNav(id)
                      setSidebarOpen(false)
                    }}
                    className="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all"
                    style={page === id ? { background: "#1C4A5E1A", color: "#1C4A5E" } : { color: "var(--muted-foreground)" }}
                  >
                    <Icon size={18} />
                    <span>{label}</span>
                  </button>
                ))}
              </div>
            </nav>

            {/* Logout Button */}
            <div className="p-4 border-t border-border/50">
              <button
                onClick={logout}
                className="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold transition-all hover:bg-muted text-muted-foreground"
              >
                <LogOut size={18} />
                <span>تسجيل الخروج</span>
              </button>
            </div>
          </div>
        </aside>
      )}

      {/* Header */}
      <header className="bg-white border-b border-border/50 sticky top-0 z-30">
        <div className="max-w-5xl mx-auto px-4 sm:px-5 py-3.5 flex items-center justify-between">
          <div className="flex items-center gap-3">
            {/* Mobile Menu Button */}
            <button
              onClick={toggleSidebar}
              className="sm:hidden p-2 -ml-2 rounded-lg hover:bg-muted transition-colors"
              aria-label="فتح القائمة"
            >
              <Menu size={20} />
            </button>

            <div className="flex items-center gap-2.5">
              <div className="w-9 h-9 rounded-lg flex items-center justify-center shrink-0" style={{ background: "#1C4A5E" }}>
                <Stethoscope size={18} color="#B8850A" />
              </div>
              <p className="font-bold text-foreground text-sm sm:text-base" style={{ fontFamily: "Cairo, sans-serif" }}>Lora Clinic</p>
            </div>
          </div>

          {/* Desktop Navigation */}
          <nav className="hidden sm:flex items-center gap-1">
            {NAV.map(({ id, label, icon: Icon }) => (
              <button
                key={id}
                onClick={() => onNav(id)}
                className="flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-semibold transition-all"
                style={page === id ? { background: "#1C4A5E1A", color: "#1C4A5E" } : { color: "var(--muted-foreground)" }}
              >
                <Icon size={16} /> {label}
              </button>
            ))}
          </nav>

          <div className="flex items-center gap-2 sm:gap-3">
            <div className="text-left hidden lg:block">
              <p className="text-sm font-semibold text-foreground">{user?.name}</p>
            </div>
            <button onClick={logout} className="p-2 rounded-xl hover:bg-muted transition text-muted-foreground" title="تسجيل الخروج">
              <LogOut size={17} />
            </button>
          </div>
        </div>
      </header>

      {/* Main Content */}
      <main className="max-w-5xl mx-auto p-4 sm:p-5 md:p-8">{children}</main>
    </div>
  )
}
