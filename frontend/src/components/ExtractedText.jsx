export default function ExtractedText({ text }) {
  return (
    <div className="rounded-xl border border-border/50 p-3">
      <p className="text-xs font-semibold text-foreground mb-2">النص المستخرج آليًا</p>
      {text ? (
        <p dir="auto" className="text-sm text-foreground whitespace-pre-wrap max-h-60 overflow-y-auto">{text}</p>
      ) : (
        <p className="text-sm text-muted-foreground">لم يُعثر على نص قابل للقراءة في هذا الملف.</p>
      )}
      <p className="text-[11px] text-muted-foreground mt-2">قد يحتوي الاستخراج الآلي على أخطاء، ولا يُعد تشخيصًا طبيًا.</p>
    </div>
  )
}
