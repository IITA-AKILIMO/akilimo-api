import { Link } from '@inertiajs/react'
import AdminLayout from '../../layouts/AdminLayout'

interface Failed {
    country: string
    language: string
    section: string
    todo: string
    see: string
    note: string | null
    screenshots: { id: number; url: string }[]
}

interface Attached {
    country: string
    section: string
    todo: string
    note: string | null
    screenshots: { id: number; url: string }[]
}

interface Props {
    run: {
        id: number
        tester_name: string | null
        phone_model: string | null
        android_version: string | null
        app_version: string | null
        tested_on: string | null
        passed: number
        failed: number
        screenshots: number
    }
    failed: Failed[]
    attached: Attached[]
}

function Field({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="col-sm-6 col-md-3">
            <p className="text-muted small mb-0">{label}</p>
            <p className="fw-medium mb-2">{value || '—'}</p>
        </div>
    )
}

export default function PhoneTestsShow({ run, failed, attached }: Props) {
    return (
        <AdminLayout title={run.tester_name || 'Phone test'}>
            <p><Link href="/admin/phone-tests">&larr; All results</Link></p>

            <div className="card shadow-sm mb-3">
                <div className="card-body">
                    <div className="row">
                        <Field label="Phone" value={run.phone_model} />
                        <Field label="Android" value={run.android_version} />
                        <Field label="App version" value={run.app_version} />
                        <Field label="Date" value={run.tested_on} />
                    </div>
                    <span className="badge bg-success me-2">{run.passed} passed</span>
                    <span className={`badge me-2 ${run.failed ? 'bg-danger' : 'bg-secondary'}`}>{run.failed} failed</span>
                    <span className="badge bg-secondary">{run.screenshots} pictures</span>
                </div>
            </div>

            <h2 className="h5 mb-3">What failed ({failed.length})</h2>
            {failed.length === 0 && <p className="text-muted">Nothing failed so far.</p>}
            {failed.map((f, i) => (
                <div key={i} className="card shadow-sm mb-2">
                    <div className="card-body">
                        <div className="text-muted small mb-1">
                            <span className="badge bg-secondary me-1">{f.country}</span>
                            <span className="badge bg-secondary me-1">{f.language}</span>
                            {f.section}
                        </div>
                        <p className="fw-bold mb-1">{f.todo}</p>
                        <p className="text-muted small mb-2">Should see: {f.see}</p>
                        {f.note && <p className="mb-2">{f.note}</p>}
                        <div className="d-flex flex-wrap gap-2">
                            {f.screenshots.map((s) => (
                                <a key={s.id} href={s.url} target="_blank" rel="noreferrer">
                                    <img src={s.url} alt="Screenshot" width={140} height={140} className="rounded border" style={{ objectFit: 'cover' }} />
                                </a>
                            ))}
                        </div>
                    </div>
                </div>
            ))}

            {attached.length > 0 && (
                <>
                    <h2 className="h5 mt-4 mb-3">Notes and pictures on other checks ({attached.length})</h2>
                    {attached.map((a, i) => (
                        <div key={i} className="card shadow-sm mb-2">
                            <div className="card-body">
                                <div className="text-muted small mb-1">
                                    <span className="badge bg-secondary me-1">{a.country}</span>
                                    {a.section}
                                </div>
                                <p className="fw-bold mb-1">{a.todo}</p>
                                {a.note && <p className="mb-2">{a.note}</p>}
                                <div className="d-flex flex-wrap gap-2">
                                    {a.screenshots.map((s) => (
                                        <a key={s.id} href={s.url} target="_blank" rel="noreferrer">
                                            <img src={s.url} alt="Screenshot" width={140} height={140} className="rounded border" style={{ objectFit: 'cover' }} />
                                        </a>
                                    ))}
                                </div>
                            </div>
                        </div>
                    ))}
                </>
            )}
        </AdminLayout>
    )
}
