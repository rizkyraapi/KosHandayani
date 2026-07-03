'use client';

import { FormEvent, useCallback, useEffect, useMemo, useState } from 'react';
import {
  Building2,
  ExternalLink,
  ImageIcon,
  Loader2,
  MapPin,
  Pencil,
  RefreshCw,
  Save,
  X,
} from 'lucide-react';
import {
  EmptyPanel,
  ErrorPanel,
  LoadingPanel,
  MetricCard,
  OwnerButton,
  OwnerCard,
  OwnerInput,
  OwnerPage,
  OwnerPageHeader,
  SectionHeader,
} from '@/components/owner/OwnerUi';
import { getOwnerBranches, updateOwnerBranch, type OwnerBranch } from '@/lib/api';
import { getAuthErrorMessage } from '@/lib/auth';

const maxCoverSizeMb = 10;
const allowedCoverTypes = ['image/jpeg', 'image/png', 'image/webp'];

type BranchFormState = {
  branch_name: string;
  city: string;
  address: string;
  description: string;
  maps_url: string;
};

function emptyForm(branch?: OwnerBranch): BranchFormState {
  return {
    branch_name: branch?.branch_name || '',
    city: branch?.city || '',
    address: branch?.address || '',
    description: branch?.description || '',
    maps_url: branch?.maps_url || '',
  };
}

function BranchCover({
  branch,
  className = '',
}: {
  branch: Pick<OwnerBranch, 'branch_name' | 'cover_image_url'>;
  className?: string;
}) {
  return (
    <div className={`relative overflow-hidden bg-[#e7eeff] ${className}`}>
      {branch.cover_image_url ? (
        <div
          aria-label={branch.branch_name}
          className="h-full w-full bg-cover bg-center"
          role="img"
          style={{ backgroundImage: `url("${branch.cover_image_url}")` }}
        />
      ) : (
        <div className="flex h-full min-h-48 items-center justify-center text-[#006e2f]">
          <Building2 size={44} />
        </div>
      )}
      <div className="absolute inset-0 bg-gradient-to-t from-[#111c2d]/45 via-transparent to-transparent" />
    </div>
  );
}

function HomepagePreview({
  branch,
  previewUrl,
  form,
}: {
  branch: OwnerBranch;
  previewUrl: string;
  form: BranchFormState;
}) {
  return (
    <div className="rounded-3xl border border-[#e7eeff] bg-[#f9f9ff] p-4">
      <p className="mb-3 text-xs font-bold uppercase tracking-[0.14em] text-[#006e2f]">
        Pratinjau Beranda
      </p>
      <div className="overflow-hidden rounded-2xl bg-white shadow-[0_16px_40px_rgba(17,28,45,0.08)]">
        <div className="grid md:grid-cols-[44%_1fr]">
          <div className="relative min-h-56 overflow-hidden bg-[#e7eeff]">
            {previewUrl ? (
              <div
                aria-label={form.branch_name || branch.branch_name}
                className="h-full w-full bg-cover bg-center"
                role="img"
                style={{ backgroundImage: `url("${previewUrl}")` }}
              />
            ) : (
              <div className="flex h-full min-h-56 items-center justify-center text-[#006e2f]">
                <ImageIcon size={42} />
              </div>
            )}
            <span className="absolute bottom-4 left-4 rounded-full bg-white px-4 py-2 text-xs font-extrabold text-[#006e2f] shadow-lg">
              {branch.available_room_count > 0 ? `${branch.available_room_count} kamar tersedia` : 'Data kamar tersedia belum ada'}
            </span>
          </div>
          <div className="p-5">
            <span className="inline-flex items-center gap-1 rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-[#006e2f]">
              <MapPin size={14} />
              {form.city || 'Area belum diatur'}
            </span>
            <h3 className="mt-4 text-2xl font-black tracking-[-0.04em] text-[#111c2d]">
              {form.branch_name || branch.branch_name}
            </h3>
            <p className="mt-3 text-sm leading-6 text-[#3d4a3d]">
              {form.description || `Cabang ${form.branch_name || branch.branch_name} tersedia dalam jaringan KosHandayani.`}
            </p>
            <div className="mt-4 rounded-2xl border border-[#e7eeff] bg-[#f9f9ff] p-4">
              <p className="text-xs font-bold uppercase tracking-[0.1em] text-[#3d4a3d]">Alamat</p>
              <p className="mt-1 text-sm font-semibold text-[#111c2d]">
                {form.address || 'Alamat cabang belum diatur.'}
              </p>
            </div>
            <button
              type="button"
              className="mt-5 inline-flex h-11 items-center justify-center rounded-full bg-[#006e2f] px-5 text-sm font-extrabold text-white"
            >
              Lihat kamar cabang ini
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

function BranchDrawer({
  branch,
  saving,
  error,
  success,
  onClose,
  onSubmit,
}: {
  branch: OwnerBranch | null;
  saving: boolean;
  error: string;
  success: string;
  onClose: () => void;
  onSubmit: (branch: OwnerBranch, form: BranchFormState, cover: File | null) => Promise<void>;
}) {
  const [form, setForm] = useState<BranchFormState>(emptyForm(branch || undefined));
  const [cover, setCover] = useState<File | null>(null);
  const [coverError, setCoverError] = useState('');
  const [previewUrl, setPreviewUrl] = useState(branch?.cover_image_url || '');

  useEffect(() => {
    return () => {
      if (previewUrl.startsWith('blob:')) {
        URL.revokeObjectURL(previewUrl);
      }
    };
  }, [previewUrl]);

  if (!branch) return null;

  function updateField(field: keyof BranchFormState, value: string) {
    setForm((current) => ({ ...current, [field]: value }));
  }

  function handleCoverChange(file: File | null) {
    if (!file) return;

    if (!allowedCoverTypes.includes(file.type)) {
      setCoverError('Foto cabang harus berupa JPG, PNG, atau WEBP.');
      return;
    }

    if (file.size > maxCoverSizeMb * 1024 * 1024) {
      setCoverError(`Ukuran foto cabang maksimal ${maxCoverSizeMb} MB.`);
      return;
    }

    setCoverError('');
    setCover(file);
    setPreviewUrl((previousUrl) => {
      if (previousUrl.startsWith('blob:')) {
        URL.revokeObjectURL(previousUrl);
      }

      return URL.createObjectURL(file);
    });
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!branch) return;

    await onSubmit(branch, form, cover);
  }

  return (
    <div className="fixed inset-0 z-[70]">
      <button
        type="button"
        aria-label="Tutup panel cabang"
        className="absolute inset-0 bg-[#111c2d]/45"
        onClick={onClose}
      />
      <aside className="absolute right-0 top-0 flex h-full w-full max-w-3xl flex-col overflow-y-auto bg-white shadow-2xl">
        <div className="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-[#e7eeff] bg-white/95 px-5 py-5 backdrop-blur">
          <div>
            <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#006e2f]">Kelola Cabang</p>
            <h2 className="mt-1 text-3xl font-black tracking-[-0.04em] text-[#111c2d]">
              {branch.branch_name}
            </h2>
          </div>
          <button
            type="button"
            className="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#f0f3ff] text-[#3d4a3d] transition hover:bg-[#e7eeff]"
            aria-label="Tutup"
            onClick={onClose}
          >
            <X size={19} />
          </button>
        </div>

        <div className="grid gap-6 px-5 py-6">
          {(error || success || coverError) && (
            <div className={`rounded-2xl border px-4 py-3 text-sm font-semibold ${
              error || coverError
                ? 'border-red-100 bg-red-50 text-red-800'
                : 'border-green-100 bg-green-50 text-green-800'
            }`}>
              {error || coverError || success}
            </div>
          )}

          <form onSubmit={submit} className="grid gap-5">
            <div className="grid gap-4 sm:grid-cols-2">
              <label className="grid gap-2 text-sm font-bold text-[#3d4a3d]">
                Nama Cabang
                <OwnerInput
                  value={form.branch_name}
                  onChange={(value) => updateField('branch_name', value)}
                  placeholder="Contoh: Cabang Setiabudi"
                />
              </label>
              <label className="grid gap-2 text-sm font-bold text-[#3d4a3d]">
                Kota / Area
                <OwnerInput
                  value={form.city}
                  onChange={(value) => updateField('city', value)}
                  placeholder="Contoh: Jakarta Selatan"
                />
              </label>
            </div>

            <label className="grid gap-2 text-sm font-bold text-[#3d4a3d]">
              Alamat
              <textarea
                rows={3}
                value={form.address}
                onChange={(event) => updateField('address', event.currentTarget.value)}
                className="rounded-xl border border-[#d8e3fb] bg-white px-4 py-3 text-sm text-[#111c2d] outline-none transition placeholder:text-[#6d7b6c] focus:border-[#006e2f] focus:ring-2 focus:ring-green-100"
                placeholder="Alamat lengkap cabang"
              />
            </label>

            <label className="grid gap-2 text-sm font-bold text-[#3d4a3d]">
              Deskripsi
              <textarea
                rows={4}
                value={form.description}
                onChange={(event) => updateField('description', event.currentTarget.value)}
                className="rounded-xl border border-[#d8e3fb] bg-white px-4 py-3 text-sm text-[#111c2d] outline-none transition placeholder:text-[#6d7b6c] focus:border-[#006e2f] focus:ring-2 focus:ring-green-100"
                placeholder="Ringkasan singkat untuk beranda"
              />
            </label>

            <label className="grid gap-2 text-sm font-bold text-[#3d4a3d]">
              Tautan Google Maps
              <OwnerInput
                value={form.maps_url}
                onChange={(value) => updateField('maps_url', value)}
                placeholder="Tempel tautan Google Maps di sini"
              />
              {form.maps_url ? (
                <a
                  href={form.maps_url}
                  target="_blank"
                  rel="noreferrer"
                  className="inline-flex w-fit items-center gap-2 text-xs font-bold text-[#006e2f] hover:underline"
                >
                  <ExternalLink size={14} />
                  Lihat di Google Maps
                </a>
              ) : (
                <span className="text-xs font-semibold text-[#6d7b6c]">Tambahkan tautan Google Maps agar lokasi cabang mudah dibuka.</span>
              )}
            </label>

            <label className="grid gap-2 text-sm font-bold text-[#3d4a3d]">
              Unggah Foto Cabang
              <input
                type="file"
                accept=".jpg,.jpeg,.png,.webp"
                onChange={(event) => handleCoverChange(event.currentTarget.files?.[0] ?? null)}
                className="rounded-xl border border-dashed border-[#bccbb9] bg-[#f9f9ff] px-4 py-3 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:font-bold file:text-[#006e2f]"
              />
              <span className="text-xs font-semibold text-[#6d7b6c]">JPG, PNG, atau WEBP. Maksimal {maxCoverSizeMb} MB.</span>
            </label>

            <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <OwnerButton variant="ghost" onClick={onClose} disabled={saving}>
                Batal
              </OwnerButton>
              <OwnerButton type="submit" disabled={saving || !form.branch_name.trim()}>
                {saving ? <Loader2 className="animate-spin" size={17} /> : <Save size={17} />}
                {saving ? 'Menyimpan...' : 'Simpan Cabang'}
              </OwnerButton>
            </div>
          </form>

          <HomepagePreview branch={branch} form={form} previewUrl={previewUrl} />
        </div>
      </aside>
    </div>
  );
}

export default function Page() {
  const [branches, setBranches] = useState<OwnerBranch[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [drawerError, setDrawerError] = useState('');
  const [drawerSuccess, setDrawerSuccess] = useState('');
  const [savingId, setSavingId] = useState<number | null>(null);
  const [selectedBranch, setSelectedBranch] = useState<OwnerBranch | null>(null);

  const load = useCallback(async () => {
    try {
      setLoading(true);
      setError('');
      setBranches(await getOwnerBranches());
    } catch (loadError) {
      setError(getAuthErrorMessage(loadError, 'Data cabang belum dapat dimuat.'));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    void Promise.resolve().then(load);
  }, [load]);

  useEffect(() => {
    if (!selectedBranch) return undefined;

    const originalOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') {
        setSelectedBranch(null);
      }
    }

    document.addEventListener('keydown', handleKeyDown);

    return () => {
      document.body.style.overflow = originalOverflow;
      document.removeEventListener('keydown', handleKeyDown);
    };
  }, [selectedBranch]);

  const summary = useMemo(() => ({
    branches: branches.length,
    rooms: branches.reduce((total, branch) => total + branch.room_count, 0),
    available: branches.reduce((total, branch) => total + branch.available_room_count, 0),
    occupied: branches.reduce((total, branch) => total + branch.occupied_room_count, 0),
  }), [branches]);

  function openDrawer(branch: OwnerBranch) {
    setDrawerError('');
    setDrawerSuccess('');
    setSelectedBranch(branch);
  }

  async function handleSubmit(branch: OwnerBranch, form: BranchFormState, cover: File | null) {
    try {
      setSavingId(branch.id);
      setDrawerError('');
      setDrawerSuccess('');
      const updated = await updateOwnerBranch(branch.id, {
        ...form,
        branch_name: form.branch_name.trim(),
        city: form.city.trim(),
        address: form.address.trim(),
        description: form.description.trim(),
        maps_url: form.maps_url.trim(),
        cover_image: cover,
      });

      setBranches((current) => current.map((item) => (item.id === updated.id ? updated : item)));
      setSelectedBranch(updated);
      setDrawerSuccess('Informasi cabang berhasil diperbarui.');
    } catch (saveError) {
      setDrawerError(getAuthErrorMessage(saveError, 'Gagal menyimpan informasi cabang.'));
    } finally {
      setSavingId(null);
    }
  }

  return (
    <OwnerPage>
      <OwnerPageHeader
        eyebrow="Data Cabang"
        title="Manajemen Cabang"
        description="Kelola informasi cabang yang tampil di beranda tanpa mengubah data kamar, pembayaran, atau laporan."
        actions={(
          <OwnerButton onClick={() => void load()} variant="secondary" disabled={loading}>
            <RefreshCw size={17} />
            Segarkan
          </OwnerButton>
        )}
      />

      <div className="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <MetricCard label="Total Cabang" value={summary.branches} icon={Building2} tone="green" />
        <MetricCard label="Total Kamar" value={summary.rooms} icon={Building2} tone="blue" />
        <MetricCard label="Kamar Tersedia" value={summary.available} icon={Building2} tone="amber" />
        <MetricCard label="Kamar Terisi" value={summary.occupied} icon={Building2} tone="purple" />
      </div>

      {loading && branches.length === 0 ? (
        <LoadingPanel label="Memuat data cabang..." />
      ) : error && branches.length === 0 ? (
        <ErrorPanel message={error} onRetry={() => void load()} />
      ) : (
        <OwnerCard>
          <SectionHeader
            title="Daftar Cabang"
            description="Informasi ini akan tampil pada bagian Informasi Cabang di beranda."
          />

          {branches.length === 0 ? (
            <EmptyPanel
              title="Belum ada cabang"
              description="Cabang akan muncul setelah data cabang tersedia."
              icon={Building2}
            />
          ) : (
            <div className="grid gap-5 lg:grid-cols-2">
              {branches.map((branch) => (
                <article key={branch.id} className="overflow-hidden rounded-3xl border border-[#e7eeff] bg-[#f9f9ff]">
                  <BranchCover branch={branch} className="h-56" />
                  <div className="p-5">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                      <div>
                        <p className="text-xs font-bold uppercase tracking-[0.14em] text-[#006e2f]">
                          {branch.city || 'Area belum diatur'}
                        </p>
                        <h3 className="mt-2 text-2xl font-black tracking-[-0.04em] text-[#111c2d]">
                          {branch.branch_name}
                        </h3>
                      </div>
                      {branch.maps_url ? (
                        <a
                          href={branch.maps_url}
                          target="_blank"
                          rel="noreferrer"
                          className="inline-flex items-center gap-2 rounded-xl bg-green-50 px-3 py-2 text-xs font-bold text-[#006e2f] hover:bg-green-100"
                        >
                          <ExternalLink size={14} />
                          Lihat di Google Maps
                        </a>
                      ) : null}
                    </div>

                    <p className="mt-3 text-sm leading-6 text-[#3d4a3d]">
                      {branch.address || 'Alamat cabang belum diatur.'}
                    </p>

                    <div className="mt-5 grid gap-3 sm:grid-cols-3">
                      <div className="rounded-2xl bg-white p-4">
                        <p className="text-xs font-bold uppercase text-[#3d4a3d]">Jumlah kamar</p>
                        <p className="mt-1 text-2xl font-black text-[#111c2d]">{branch.room_count}</p>
                      </div>
                      <div className="rounded-2xl bg-white p-4">
                        <p className="text-xs font-bold uppercase text-[#3d4a3d]">Tersedia</p>
                        <p className="mt-1 text-2xl font-black text-[#006e2f]">{branch.available_room_count}</p>
                      </div>
                      <div className="rounded-2xl bg-white p-4">
                        <p className="text-xs font-bold uppercase text-[#3d4a3d]">Terisi</p>
                        <p className="mt-1 text-2xl font-black text-[#111c2d]">{branch.occupied_room_count}</p>
                      </div>
                    </div>

                    <div className="mt-5 flex flex-col gap-3 sm:flex-row">
                      <OwnerButton onClick={() => openDrawer(branch)} disabled={savingId === branch.id}>
                        <Pencil size={17} />
                        Edit
                      </OwnerButton>
                      <OwnerButton variant="secondary" onClick={() => openDrawer(branch)}>
                        <ImageIcon size={17} />
                        Pratinjau Beranda
                      </OwnerButton>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          )}
        </OwnerCard>
      )}

      <BranchDrawer
        key={selectedBranch?.id ?? 'closed'}
        branch={selectedBranch}
        saving={selectedBranch ? savingId === selectedBranch.id : false}
        error={drawerError}
        success={drawerSuccess}
        onClose={() => setSelectedBranch(null)}
        onSubmit={handleSubmit}
      />
    </OwnerPage>
  );
}
