'use client';

import { useEffect, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import Navbar from '@/components/Navbar';
import RentalApplicationForm from '@/components/RentalApplicationForm';
import { useAuth } from '@/contexts/AuthContext';
import { useLanguage } from '@/contexts/LanguageContext';
import { getRoomById, type ApiRoom } from '@/lib/api';

const fallbackImageUrl = 'https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg?auto=compress&cs=tinysrgb&w=900';

function formatRupiah(price: number) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(price);
}

export default function Page() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { user, isLoading: isAuthLoading } = useAuth();
  const { t } = useLanguage();
  const [room, setRoom] = useState<ApiRoom | null>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState('');
  const roleError = !isAuthLoading && user && user.role !== 'tenant'
    ? t('room.specialTenant')
    : '';

  useEffect(() => {
    if (isAuthLoading) return;

    if (!user) {
      router.replace('/login');
      return;
    }

    if (user.role !== 'tenant') {
      return;
    }

    if (!user.profile_completed) {
      router.replace('/tenant/profil');
      return;
    }

    let isMounted = true;

    async function loadRoom() {
      try {
        setIsLoading(true);
        setError('');
        const detail = await getRoomById(params.id);

        if (!detail.is_available || detail.room_status !== 'available') {
          setError(t('room.applyUnavailableNotice'));
        }

        if (isMounted) {
          setRoom(detail);
        }
      } catch (loadError) {
        if (isMounted) {
          setError(loadError instanceof Error ? loadError.message : t('room.loadFailed'));
        }
      } finally {
        if (isMounted) {
          setIsLoading(false);
        }
      }
    }

    void loadRoom();

    return () => {
      isMounted = false;
    };
  }, [isAuthLoading, params.id, router, t, user]);

  return (
    <div style={{ minHeight: '100vh', background: '#f9f9ff', color: '#111c2d', fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}>
      <style>{`
        .apply-page-main {
          max-width: 1120px;
          margin: 0 auto;
          padding: 40px 24px 72px;
        }
        .apply-page-grid {
          display: grid;
          grid-template-columns: minmax(260px, 0.8fr) minmax(0, 1.2fr);
          gap: 28px;
          align-items: start;
        }
        @media (max-width: 840px) {
          .apply-page-main {
            padding: 24px 16px 56px;
          }
          .apply-page-grid {
            grid-template-columns: 1fr;
            gap: 20px;
          }
        }
      `}</style>
      <Navbar />
      <main className="apply-page-main">
        <h1 style={{ margin: '0 0 10px', fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 'clamp(26px, 5vw, 38px)' }}>
          {t('room.applyPageTitle')}
        </h1>
        <p style={{ margin: '0 0 28px', color: '#3d4a3d' }}>
          {t('room.applySubtitle')}
        </p>

        {isLoading || isAuthLoading ? (
          <p style={{ color: '#3d4a3d', fontWeight: 700 }}>{t('common.loading')}</p>
        ) : (roleError || error) && !room ? (
          <p style={{ color: '#93000a', background: '#ffdad6', padding: 16, borderRadius: 10, fontWeight: 700 }}>{roleError || error}</p>
        ) : room ? (
          <div className="apply-page-grid">
            <aside style={{ background: '#fff', borderRadius: 12, padding: 18, boxShadow: '0 12px 36px rgba(17,28,45,0.05)' }}>
              <img
                src={room.thumbnail || fallbackImageUrl}
                alt={room.room_name}
                style={{ width: '100%', height: 210, objectFit: 'cover', borderRadius: 10, marginBottom: 16 }}
              />
              <h2 style={{ margin: 0, fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 22 }}>{room.room_name}</h2>
              <p style={{ margin: '8px 0 0', color: '#006e2f', fontWeight: 800 }}>
                {formatRupiah(room.price)} {t('room.perMonth')}
              </p>
              <p style={{ margin: '8px 0 0', color: '#3d4a3d' }}>
                {room.branch?.branch_name || t('room.branchUnset')}
              </p>
              {error && (
                <p style={{ margin: '16px 0 0', color: '#93000a', background: '#ffdad6', padding: 12, borderRadius: 8, fontWeight: 700 }}>
                  {error}
                </p>
              )}
            </aside>
            <section style={{ background: '#fff', borderRadius: 12, padding: 20, boxShadow: '0 12px 36px rgba(17,28,45,0.05)' }}>
              <RentalApplicationForm room={room} onSuccess={() => router.push('/tenant/rental-applications?created=1')} />
            </section>
          </div>
        ) : null}
      </main>
    </div>
  );
}
