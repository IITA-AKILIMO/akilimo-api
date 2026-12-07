import { Link } from '@inertiajs/react'
import AdminLayout from '../../layouts/AdminLayout'

interface Run {
    id: number
    tester_name: string | null
    phone_model: string | null
    android_version: string | null
    app_version: string | null
    tested_on: string | null
    passed: number
    failed: number
    screenshots: number
    updated_at: string | null
}

interface Props {
    runs: Run[]
    test_url: string
}

export default function PhoneTestsIndex({ runs, test_url }: Props) {
    return (
        <AdminLayout title="Phone test results">
            <p className="text-muted">
                Testers fill in the checklist at <a href={test_url} target="_blank" rel="noreferrer">{test_url}</a>.
            </p>

            <div className="card shadow-sm">
                <div className="table-responsive">
                    <table className="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tester</th>
                                <th>Phone</th>
                                <th>Android</th>
                                <th>App version</th>
                                <th>Date</th>
                                <th>Passed</th>
                                <th>Failed</th>
                                <th>Pictures</th>
                                <th>Last saved</th>
                            </tr>
                        </thead>
                        <tbody>
                            {runs.length === 0 && (
                                <tr><td colSpan={9} className="text-center text-muted py-4">No one has started the test yet.</td></tr>
                            )}
                            {runs.map((r) => (
                                <tr key={r.id}>
                                    <td><Link href={`/admin/phone-tests/${r.id}`}>{r.tester_name || 'No name'}</Link></td>
                                    <td>{r.phone_model ?? '—'}</td>
                                    <td>{r.android_version ?? '—'}</td>
                                    <td>{r.app_version ?? '—'}</td>
                                    <td>{r.tested_on ?? '—'}</td>
                                    <td><span className="badge bg-success">{r.passed}</span></td>
                                    <td><span className={`badge ${r.failed ? 'bg-danger' : 'bg-secondary'}`}>{r.failed}</span></td>
                                    <td>{r.screenshots}</td>
                                    <td>{r.updated_at ? new Date(r.updated_at).toLocaleString() : '—'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    )
}
