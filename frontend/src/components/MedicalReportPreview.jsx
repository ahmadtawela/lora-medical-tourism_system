import { useEffect, useState } from "react"
import { Download } from "lucide-react"

export default function MedicalReportPreview({ report, loadFile }) {
  const [fileUrl, setFileUrl] = useState(null)
  const [error, setError] = useState("")

  useEffect(() => {
    let active = true
    let objectUrl = null
    setFileUrl(null)
    setError("")

    loadFile(report.id)
      .then((file) => {
        objectUrl = URL.createObjectURL(file)
        if (active) setFileUrl(objectUrl)
        else URL.revokeObjectURL(objectUrl)
      })
      .catch((loadError) => {
        if (active) setError(loadError.message)
      })

    return () => {
      active = false
      if (objectUrl) URL.revokeObjectURL(objectUrl)
    }
  }, [report.id, loadFile])

  if (error) {
    return <p role="alert" className="text-sm text-destructive">{error}</p>
  }

  if (!fileUrl) {
    return <p className="text-sm text-muted-foreground text-center py-6">جارِ تحميل الملف...</p>
  }

  if (report.file_type === "image") {
    return (
      <img
        src={fileUrl}
        alt={report.diagnosis_name}
        onError={() => setError("تعذر عرض الصورة. قد يكون الملف تالفًا.")}
        className="rounded-xl border border-border/50 max-h-[60vh] w-full object-contain"
      />
    )
  }

  return (
    <div className="flex flex-col gap-2">
      <iframe
        src={fileUrl}
        title={report.file_name}
        className="w-full h-[60vh] rounded-xl border border-border/50"
      />
      <a
        href={fileUrl}
        download={report.file_name}
        className="flex items-center justify-center gap-2 py-2 rounded-xl text-sm text-primary font-semibold hover:bg-muted transition"
      >
        <Download size={16} /> تنزيل ملف PDF
      </a>
    </div>
  )
}
