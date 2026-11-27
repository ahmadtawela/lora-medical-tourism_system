import { useState } from "react"
import { Upload } from "lucide-react"
import { patientApi } from "../../api/lora-clinic-api-client"
import { useApiQuery } from "../../hooks/useApiQuery"
import {
  $C, $D, StatusPill, LoadingBlock, ErrorBlock, EmptyState, ModalShell, FieldError, inputClass, labelClass,
} from "../../components/shared"

export default function PatientInvoicesPage() {
  const { data, loading, error, refetch } = useApiQuery(() => patientApi.invoices.list(), [])
  const [paymentInvoice, setPaymentInvoice] = useState(null)
  const [paymentMessage, setPaymentMessage] = useState("")

  return (
    <div className="flex flex-col gap-5">
      <div>
        <h1 className="text-2xl font-bold text-foreground" style={{ fontFamily: "Cairo, sans-serif" }}>فواتيري</h1>
        <p className="text-muted-foreground text-sm mt-0.5">{data?.meta?.total ?? "—"} فاتورة</p>
        <p className="text-xs text-muted-foreground mt-1">الدفع بتحويل يدوي؛ يُحدّث رصيد الفاتورة بعد مراجعة الأدمن لإيصال التحويل واعتماده.</p>
      </div>

      {paymentMessage && <p role="status" className="text-sm text-green-700">{paymentMessage}</p>}

      {loading ? <LoadingBlock /> : error ? <ErrorBlock message={error.message} onRetry={refetch} /> : data.data.length === 0 ? (
        <div className="bg-card rounded-2xl border border-border/50">
          <EmptyState title="لا توجد فواتير بعد" />
        </div>
      ) : (
        <div className="flex flex-col gap-4">
          {data.data.map((inv) => (
            <div key={inv.id} className="bg-card rounded-2xl border border-border/50 p-5">
              <div className="flex items-start justify-between flex-wrap gap-2 mb-4">
                <div>
                  <StatusPill status={inv.status} label={inv.status_label} />
                  <p className="font-mono text-sm text-foreground mt-2">{inv.invoice_number}</p>
                  <p className="text-xs text-muted-foreground">{inv.operation_type}</p>
                </div>
                <p className="text-xs text-muted-foreground">استحقاق: {$D(inv.due_date)}</p>
              </div>
              <div className="grid grid-cols-3 gap-3 mb-3">
                <div className="bg-muted rounded-xl p-3 text-center">
                  <p className="text-xs text-muted-foreground">المتبقي</p>
                  <p className="font-bold text-foreground mt-1">{$C(inv.remaining_amount)}</p>
                </div>
                <div className="bg-muted rounded-xl p-3 text-center">
                  <p className="text-xs text-muted-foreground">المدفوع</p>
                  <p className="font-bold text-foreground mt-1">{$C(inv.paid_amount)}</p>
                </div>
                <div className="bg-muted rounded-xl p-3 text-center">
                  <p className="text-xs text-muted-foreground">الإجمالي</p>
                  <p className="font-bold text-foreground mt-1">{$C(inv.total_amount)}</p>
                </div>
              </div>
              <div className="flex items-center justify-between text-xs text-muted-foreground mb-1">
                <span>نسبة السداد</span><span>{inv.payment_percentage}%</span>
              </div>
              <div className="h-2 rounded-full bg-muted overflow-hidden">
                <div className="h-full rounded-full" style={{ width: `${inv.payment_percentage}%`, background: "#2D6A4F" }} />
              </div>
              {inv.pending_payment ? (
                <p className="text-sm text-amber-700 mt-3">
                  طلب سداد بقيمة {$C(inv.pending_payment.amount)} قيد مراجعة الإدارة.
                </p>
              ) : (
                <>
                  {inv.latest_payment?.status === "rejected" && (
                    <p className="text-sm text-destructive mt-3">لم يُعتمد آخر طلب سداد. يمكنك إرسال إيصال جديد.</p>
                  )}
                  {inv.remaining_amount > 0 && (
                    <button
                      onClick={() => { setPaymentMessage(""); setPaymentInvoice(inv) }}
                      className="mt-4 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
                      style={{ background: "#1C4A5E" }}
                    >
                      <Upload size={16} /> دفع الفاتورة / إرسال إيصال
                    </button>
                  )}
                </>
              )}
            </div>
          ))}
        </div>
      )}

      {paymentInvoice && (
        <InvoicePaymentModal
          invoice={paymentInvoice}
          instructions={data?.payment_instructions}
          onClose={() => setPaymentInvoice(null)}
          onSaved={() => {
            setPaymentInvoice(null)
            setPaymentMessage("تم إرسال طلب السداد وإيصال التحويل إلى الأدمن للمراجعة.")
            refetch()
          }}
        />
      )}
    </div>
  )
}

function InvoicePaymentModal({ invoice, instructions, onClose, onSaved }) {
  const [amount, setAmount] = useState(String(invoice.remaining_amount))
  const [receipt, setReceipt] = useState(null)
  const [saving, setSaving] = useState(false)
  const [errors, setErrors] = useState(null)
  const [submitError, setSubmitError] = useState("")

  async function handleSubmit(event) {
    event.preventDefault()
    if (!receipt) {
      setErrors({ receipt: ["يرجى إرفاق إيصال التحويل."] })
      return
    }

    setSaving(true)
    setErrors(null)
    setSubmitError("")
    const formData = new FormData()
    formData.append("amount", amount)
    formData.append("receipt", receipt)

    try {
      await patientApi.invoices.submitPayment(invoice.id, formData)
      onSaved()
    } catch (error) {
      if (error.errors) setErrors(error.errors)
      else setSubmitError(error.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <ModalShell title={`إرسال إثبات سداد ${invoice.invoice_number}`} onClose={onClose}>
      <form onSubmit={handleSubmit} className="flex flex-col gap-4">
        <p className="rounded-xl bg-muted p-3 text-sm text-foreground">
          {instructions || "حوّل المبلغ إلى حساب العيادة المعتمد ثم أرفق إيصال التحويل. تواصل مع الإدارة لمعرفة بيانات الحساب."}
        </p>
        <p className="text-xs text-muted-foreground">
          لن يتغير رصيد الفاتورة حتى يراجع الأدمن الإيصال ويعتمد الدفعة. العملة: دولار أمريكي ($).
        </p>
        <div>
          <label className={labelClass}>مبلغ الدفعة ($)</label>
          <input
            type="number"
            min="0.01"
            max={invoice.remaining_amount}
            step="0.01"
            value={amount}
            onChange={(event) => setAmount(event.target.value)}
            className={inputClass}
            required
          />
          <p className="text-xs text-muted-foreground mt-1">المتبقي على الفاتورة: {$C(invoice.remaining_amount)}</p>
          <FieldError errors={errors} field="amount" />
        </div>
        <div>
          <label className={labelClass}>إيصال التحويل (PDF أو صورة، حتى 10 MB)</label>
          <input
            type="file"
            accept=".pdf,.jpg,.jpeg,.png"
            onChange={(event) => setReceipt(event.target.files?.[0] || null)}
            className={inputClass}
            required
          />
          <FieldError errors={errors} field="receipt" />
        </div>
        {submitError && <p role="alert" className="text-sm text-destructive">{submitError}</p>}
        <div className="flex justify-end gap-2">
          <button type="button" onClick={onClose} className="px-4 py-2.5 rounded-xl text-sm font-semibold bg-muted text-foreground">
            إلغاء
          </button>
          <button type="submit" disabled={saving} className="px-5 py-2.5 rounded-xl text-sm font-semibold text-white disabled:opacity-60" style={{ background: "#1C4A5E" }}>
            {saving ? "جارٍ الإرسال..." : "إرسال للمراجعة"}
          </button>
        </div>
      </form>
    </ModalShell>
  )
}
