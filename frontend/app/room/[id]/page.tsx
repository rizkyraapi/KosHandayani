'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import Navbar from '@/components/Navbar';
import RentalApplicationForm from '@/components/RentalApplicationForm';
import RoomCard from '@/components/RoomCard';
import { useAuth } from '@/contexts/AuthContext';
import { useLanguage } from '@/contexts/LanguageContext';
import { getRoomById, getRooms, type ApiRoom } from '@/lib/api';

const fallbackImageUrl = 'https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg?auto=compress&cs=tinysrgb&w=1200';

function formatRupiah(price: number) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(price);
}

function getFacilityIcon(facilityName: string) {
  const normalized = facilityName.toLowerCase();

  if (normalized.includes('wi')) return 'wifi';
  if (normalized.includes('ac')) return 'ac_unit';
  if (normalized.includes('mandi')) return 'bathroom';
  if (normalized.includes('laundry')) return 'local_laundry_service';
  if (normalized.includes('heater')) return 'hot_tub';
  if (normalized.includes('meja')) return 'desk';
  if (normalized.includes('lemari')) return 'checkroom';

  return 'check_circle';
}

function RoomDetailStateCard({
  icon,
  title,
  description,
  tone = 'default',
  compact = false,
}: {
  icon: string;
  title: string;
  description: string;
  tone?: 'default' | 'error';
  compact?: boolean;
}) {
  const color = tone === 'error' ? '#ba1a1a' : '#006e2f';
  const background = tone === 'error' ? '#ffdad6' : '#e7eeff';

  return (
    <div
      style={{
        width: '100%',
        border: '1px dashed #bccbb9',
        borderRadius: 14,
        background: '#ffffff',
        padding: compact ? 20 : 32,
        textAlign: 'center',
      }}
    >
      <span
        className="material-symbols-outlined"
        style={{
          display: 'inline-flex',
          width: compact ? 42 : 52,
          height: compact ? 42 : 52,
          alignItems: 'center',
          justifyContent: 'center',
          borderRadius: 16,
          background,
          color,
          fontSize: compact ? 22 : 26,
        }}
      >
        {icon}
      </span>
      <h3 style={{ margin: '14px 0 0', color: '#111c2d', fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: compact ? 17 : 21, fontWeight: 800 }}>
        {title}
      </h3>
      <p style={{ margin: '6px auto 0', maxWidth: 480, color: '#3d4a3d', fontSize: 14, lineHeight: 1.6 }}>
        {description}
      </p>
    </div>
  );
}

export default function Page() {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const { user, isLoading: isAuthLoading } = useAuth();
  const { t } = useLanguage();
  const [room, setRoom] = useState<ApiRoom | null>(null);
  const [relatedRooms, setRelatedRooms] = useState<ApiRoom[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState('');
  const [isCheckingProfile, setIsCheckingProfile] = useState(false);
  const [profileWarning, setProfileWarning] = useState('');
  const [isApplyModalOpen, setIsApplyModalOpen] = useState(false);
  const [lightboxIndex, setLightboxIndex] = useState<number | null>(null);

  const getStatusLabel = useCallback((status: ApiRoom['room_status']) => {
    if (status === 'available') return t('room.available');
    if (status === 'occupied') return t('room.occupied');
    return t('room.maintenance');
  }, [t]);

  const getGenderLabel = useCallback((gender: string) => {
    if (gender === 'male') return t('room.genderMale');
    if (gender === 'female') return t('room.genderFemale');
    if (gender === 'mixed') return t('room.genderMixed');
    return gender;
  }, [t]);

  useEffect(() => {
    let isMounted = true;

    async function loadRoom() {
      try {
        setIsLoading(true);
        setError('');

        const detail = await getRoomById(params.id);
        const related = detail.branch_id
          ? await getRooms({ branch_id: detail.branch_id, exclude_id: detail.id, limit: 3 })
          : [];

        if (isMounted) {
          setRoom(detail);
          setRelatedRooms(related);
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

    loadRoom();

    return () => {
      isMounted = false;
    };
  }, [params.id, t]);

  const galleryImages = useMemo(() => {
    if (!room) return [];

    const urls = [
      ...room.images.map((image) => image.image_url),
      room.thumbnail,
    ].filter((url): url is string => Boolean(url));

    return Array.from(new Set(urls));
  }, [room]);

  const lightboxImages = useMemo(
    () => (galleryImages.length > 0 ? galleryImages : [fallbackImageUrl]),
    [galleryImages],
  );
  const sideImages = lightboxImages.slice(1, 4);
  const remainingGalleryCount = Math.max(0, lightboxImages.length - 4);

  const openLightbox = useCallback((index: number) => {
    setLightboxIndex(Math.max(0, Math.min(index, lightboxImages.length - 1)));
  }, [lightboxImages.length]);

  const closeLightbox = useCallback(() => {
    setLightboxIndex(null);
  }, []);

  const showPrevPhoto = useCallback(() => {
    setLightboxIndex((current) => {
      if (current === null) return null;
      return (current - 1 + lightboxImages.length) % lightboxImages.length;
    });
  }, [lightboxImages.length]);

  const showNextPhoto = useCallback(() => {
    setLightboxIndex((current) => {
      if (current === null) return null;
      return (current + 1) % lightboxImages.length;
    });
  }, [lightboxImages.length]);

  useEffect(() => {
    if (lightboxIndex === null) return;

    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    function handleKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') {
        closeLightbox();
      } else if (event.key === 'ArrowLeft' && lightboxImages.length > 1) {
        showPrevPhoto();
      } else if (event.key === 'ArrowRight' && lightboxImages.length > 1) {
        showNextPhoto();
      }
    }

    window.addEventListener('keydown', handleKeyDown);
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener('keydown', handleKeyDown);
    };
  }, [closeLightbox, lightboxImages.length, lightboxIndex, showNextPhoto, showPrevPhoto]);

  const handleApplyClick = async () => {
    if (!room) return;

    setIsCheckingProfile(true);
    setProfileWarning('');

    if (!user) {
      router.push('/login');
      return;
    }

    if (user.role !== 'tenant') {
      setProfileWarning(t('room.specialTenant'));
      setIsCheckingProfile(false);
      return;
    }

    if (!user.profile_completed) {
      router.push('/tenant/profil');
      return;
    }

    setIsApplyModalOpen(true);
    setIsCheckingProfile(false);
  };

  if (isLoading) {
    return (
      <div style={{ minHeight: '100vh', background: '#f9f9ff', color: '#111c2d', fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}>
        <Navbar />
        <main style={{ minHeight: 'calc(100vh - 72px)', display: 'grid', placeItems: 'center', padding: 24 }}>
          <div style={{ width: 'min(520px, 100%)' }}>
            <RoomDetailStateCard
              icon="progress_activity"
              title={t('room.loadingDetail')}
              description={t('rooms.loadingDesc')}
            />
          </div>
        </main>
      </div>
    );
  }

  if (error || !room) {
    return (
      <div style={{ minHeight: '100vh', background: '#f9f9ff', color: '#111c2d', fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}>
        <Navbar />
        <main style={{ minHeight: 'calc(100vh - 72px)', display: 'grid', placeItems: 'center', padding: 24 }}>
          <div style={{ width: 'min(520px, 100%)' }}>
            <RoomDetailStateCard
              icon="error"
              title={t('room.notFound')}
              description={error || t('room.loadFailed')}
              tone="error"
            />
          </div>
        </main>
      </div>
    );
  }

  const hasSideImages = sideImages.length > 0;
  const statusTone = room.room_status === 'available'
    ? { bg: '#dcfce7', color: '#166534' }
    : room.room_status === 'occupied'
      ? { bg: '#fee2e2', color: '#991b1b' }
      : { bg: '#fef3c7', color: '#92400e' };

  return (
    <div style={{ minHeight: '100vh', background: '#f9f9ff', color: '#111c2d', fontFamily: 'var(--font-manrope), Manrope, sans-serif', overflowX: 'hidden' }}>
      <style>{`
        .room-detail-main {
          max-width: 1120px;
          margin: 0 auto;
          padding: 24px 24px 72px;
        }

        .room-detail-gallery {
          display: grid;
          grid-template-columns: ${hasSideImages ? 'minmax(0, 2fr) minmax(240px, 1fr)' : '1fr'};
          gap: 12px;
          margin-bottom: 32px;
        }

        .room-detail-gallery-main-btn {
          position: relative;
          display: block;
          width: 100%;
          height: 440px;
          padding: 0;
          border: 0;
          border-radius: 14px;
          overflow: hidden;
          cursor: pointer;
          background: #e7eeff;
        }

        .room-detail-gallery-main-btn img,
        .room-detail-thumb-btn img {
          width: 100%;
          height: 100%;
          object-fit: cover;
          display: block;
          transition: transform 0.25s ease;
        }

        .room-detail-gallery-main-btn:hover img,
        .room-detail-thumb-btn:hover img {
          transform: scale(1.03);
        }

        .room-detail-gallery-thumbs {
          display: grid;
          grid-template-rows: repeat(${Math.max(1, sideImages.length)}, minmax(0, 1fr));
          gap: 12px;
          height: 440px;
        }

        .room-detail-thumb-btn {
          position: relative;
          display: block;
          width: 100%;
          height: 100%;
          min-height: 0;
          padding: 0;
          border: 0;
          border-radius: 12px;
          overflow: hidden;
          cursor: pointer;
          background: #e7eeff;
        }

        .room-detail-photo-pill {
          position: absolute;
          right: 14px;
          bottom: 14px;
          display: inline-flex;
          align-items: center;
          gap: 6px;
          padding: 8px 13px;
          border-radius: 999px;
          background: rgba(17, 28, 45, 0.76);
          color: #ffffff;
          font-size: 12px;
          font-weight: 700;
          backdrop-filter: blur(8px);
          pointer-events: none;
        }

        .room-detail-layout {
          display: grid;
          grid-template-columns: minmax(0, 1.7fr) minmax(300px, 0.8fr);
          gap: 32px;
          align-items: start;
        }

        .room-detail-aside {
          position: sticky;
          top: 94px;
          min-width: 0;
        }

        .room-detail-facilities {
          display: grid;
          grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
          gap: 12px;
        }

        .room-detail-related-grid {
          display: grid;
          grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
          gap: 20px;
        }

        .lightbox-nav-btn {
          position: absolute;
          top: 50%;
          transform: translateY(-50%);
          width: 44px;
          height: 44px;
          border-radius: 999px;
          border: 1px solid rgba(255, 255, 255, 0.25);
          background: rgba(15, 23, 42, 0.72);
          color: #ffffff;
          display: inline-flex;
          align-items: center;
          justify-content: center;
          cursor: pointer;
          z-index: 2;
          transition: background 0.15s ease;
        }

        .lightbox-nav-btn:hover {
          background: rgba(0, 110, 47, 0.9);
        }

        @media (max-width: 900px) {
          .room-detail-layout {
            grid-template-columns: 1fr;
            gap: 24px;
          }

          .room-detail-aside {
            position: static;
            top: auto;
            width: 100%;
          }
        }

        @media (max-width: 760px) {
          .room-detail-main {
            padding: 16px 16px 56px;
          }

          .room-detail-gallery {
            grid-template-columns: 1fr;
            gap: 10px;
            margin-bottom: 24px;
          }

          .room-detail-gallery-main-btn {
            height: auto;
            aspect-ratio: 16 / 10;
            min-height: 220px;
            max-height: 300px;
          }

          .room-detail-gallery-thumbs {
            grid-template-rows: none;
            grid-template-columns: repeat(${Math.min(3, Math.max(1, sideImages.length))}, minmax(0, 1fr));
            height: auto;
            gap: 8px;
          }

          .room-detail-thumb-btn {
            height: 84px;
            border-radius: 10px;
          }

          .room-detail-facilities {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
          }

          .room-detail-related-grid {
            grid-template-columns: 1fr;
            gap: 16px;
          }
        }
      `}</style>
      <Navbar />

      <main className="room-detail-main">
        <section className="room-detail-gallery">
          <button
            type="button"
            className="room-detail-gallery-main-btn"
            onClick={() => openLightbox(0)}
            aria-label={`${room.room_name} - ${t('room.clickToEnlarge')}`}
          >
            <img src={lightboxImages[0]} alt={room.room_name} />
            <span className="room-detail-photo-pill">
              <span className="material-symbols-outlined" style={{ fontSize: 16 }}>zoom_in</span>
              {lightboxImages.length > 1
                ? t('room.viewAllPhotos', { count: lightboxImages.length })
                : t('room.clickToEnlarge')}
            </span>
          </button>

          {hasSideImages && (
            <div className="room-detail-gallery-thumbs">
              {sideImages.map((imgUrl, idx) => {
                const actualIndex = idx + 1;
                const isLastVisible = idx === sideImages.length - 1;

                return (
                  <button
                    key={`${imgUrl}-${actualIndex}`}
                    type="button"
                    className="room-detail-thumb-btn"
                    onClick={() => openLightbox(actualIndex)}
                    aria-label={`${room.room_name} ${actualIndex + 1} - ${t('room.clickToEnlarge')}`}
                  >
                    <img src={imgUrl} alt={`${room.room_name} ${actualIndex + 1}`} />
                    {isLastVisible && remainingGalleryCount > 0 && (
                      <div
                        style={{
                          position: 'absolute',
                          inset: 0,
                          background: 'rgba(17,28,45,0.58)',
                          color: '#fff',
                          display: 'grid',
                          placeItems: 'center',
                          fontSize: 18,
                          fontWeight: 800,
                        }}
                      >
                        +{remainingGalleryCount}
                      </div>
                    )}
                  </button>
                );
              })}
            </div>
          )}
        </section>

        <div className="room-detail-layout">
          <section style={{ display: 'flex', flexDirection: 'column', gap: 24, minWidth: 0 }}>
            <header>
              <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', marginBottom: 12 }}>
                <span style={{ padding: '6px 10px', borderRadius: 999, background: statusTone.bg, color: statusTone.color, fontSize: 12, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.03em' }}>
                  {getStatusLabel(room.room_status)}
                </span>
                <span style={{ padding: '6px 10px', borderRadius: 999, background: '#f0f3ff', color: '#3d4a3d', fontSize: 12, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.03em' }}>
                  {getGenderLabel(room.gender_type)}
                </span>
              </div>
              <h1 style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 'clamp(26px, 5vw, 42px)', lineHeight: 1.15, margin: 0, fontWeight: 800, letterSpacing: '-0.02em', wordBreak: 'break-word' }}>
                {room.room_name}
              </h1>
              <p style={{ display: 'flex', alignItems: 'center', gap: 6, color: '#3d4a3d', fontWeight: 500, fontSize: 15, lineHeight: 1.6, marginTop: 10 }}>
                <span className="material-symbols-outlined" style={{ color: '#006e2f', flexShrink: 0 }}>location_on</span>
                <span>{room.branch?.branch_name || t('room.branchUnset')}{room.branch?.city ? `, ${room.branch.city}` : ''}</span>
              </p>
            </header>

            <section style={{ background: '#fff', borderRadius: 12, padding: 20, borderLeft: '4px solid #006e2f', boxShadow: '0 12px 36px rgba(17,28,45,0.05)' }}>
              <h2 style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 20, fontWeight: 700, letterSpacing: '-0.01em', margin: '0 0 10px' }}>
                {t('room.descriptionHeading')}
              </h2>
              <p style={{ color: '#3d4a3d', fontSize: 15, fontWeight: 400, lineHeight: 1.8, margin: 0, whiteSpace: 'pre-line', wordBreak: 'break-word' }}>
                {room.description || t('room.noDescription')}
              </p>
            </section>

            <section>
              <h2 style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 21, fontWeight: 700, letterSpacing: '-0.01em', margin: '0 0 14px' }}>
                {t('room.facilitiesHeading')}
              </h2>
              {room.facilities.length > 0 ? (
                <div className="room-detail-facilities">
                  {room.facilities.map((facility) => (
                    <div
                      key={facility.id}
                      style={{
                        minHeight: 82,
                        padding: '12px 10px',
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        justifyContent: 'center',
                        gap: 8,
                        background: '#fff',
                        borderRadius: 10,
                        color: '#3d4a3d',
                        boxShadow: '0 4px 16px rgba(17,28,45,0.04)',
                      }}
                    >
                      <span className="material-symbols-outlined" style={{ color: '#006e2f', fontSize: 26 }}>
                        {getFacilityIcon(facility.facility_name)}
                      </span>
                      <span style={{ fontWeight: 600, textAlign: 'center', fontSize: 13, lineHeight: 1.4 }}>
                        {facility.facility_name}
                      </span>
                    </div>
                  ))}
                </div>
              ) : (
                <RoomDetailStateCard
                  icon="inventory_2"
                  title={t('room.facilitiesHeading')}
                  description={t('room.noFacilities')}
                  compact
                />
              )}
            </section>
          </section>

          <aside className="room-detail-aside">
            <div style={{ background: '#fff', borderRadius: 12, overflow: 'hidden', borderTop: '8px solid #006e2f', boxShadow: '0 20px 44px rgba(17,28,45,0.1)' }}>
              <div style={{ padding: 22 }}>
                <p style={{ color: '#3d4a3d', fontSize: 13, fontWeight: 500, lineHeight: 1.5, margin: '0 0 6px' }}>
                  {t('room.pricePerMonth')}
                </p>
                <h2 style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif', color: '#006e2f', fontSize: 'clamp(24px, 6vw, 30px)', fontWeight: 800, letterSpacing: '-0.02em', margin: 0 }}>
                  {formatRupiah(room.price)}
                </h2>
                <div style={{ display: 'grid', gap: 10, marginTop: 20 }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 12, padding: 12, background: '#f0f3ff', borderRadius: 8 }}>
                    <span style={{ color: '#3d4a3d', fontSize: 14, fontWeight: 400 }}>{t('room.typeLabel')}</span>
                    <strong style={{ color: '#111c2d', fontSize: 14, fontWeight: 700 }}>{getGenderLabel(room.gender_type)}</strong>
                  </div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 12, padding: 12, background: '#f0f3ff', borderRadius: 8 }}>
                    <span style={{ color: '#3d4a3d', fontSize: 14, fontWeight: 400 }}>{t('room.statusLabel')}</span>
                    <strong style={{ color: '#111c2d', fontSize: 14, fontWeight: 700 }}>{getStatusLabel(room.room_status)}</strong>
                  </div>
                </div>
                {profileWarning && (
                  <p style={{ margin: '16px 0 0', padding: 12, borderRadius: 8, color: '#93000a', background: '#ffdad6', fontSize: 14, fontWeight: 600, lineHeight: 1.5 }}>
                    {profileWarning}
                  </p>
                )}
                <button
                  type="button"
                  onClick={handleApplyClick}
                  disabled={isAuthLoading || isCheckingProfile || room.room_status !== 'available' || user?.role === 'owner'}
                  style={{
                    width: '100%',
                    minHeight: 50,
                    border: 0,
                    borderRadius: 10,
                    marginTop: 20,
                    background: room.room_status === 'available' && user?.role !== 'owner'
                      ? 'linear-gradient(135deg, #006e2f, #22c55e)'
                      : '#bccbb9',
                    color: '#fff',
                    fontWeight: 700,
                    fontSize: 15,
                    cursor: room.room_status === 'available' && user?.role !== 'owner' ? 'pointer' : 'not-allowed',
                  }}
                >
                  {isCheckingProfile || isAuthLoading
                    ? t('room.checkingProfile')
                    : room.room_status !== 'available'
                      ? t('room.unavailableCta')
                      : user?.role === 'owner'
                        ? t('room.specialTenant')
                        : t('room.applyNow')}
                </button>
              </div>
            </div>
          </aside>
        </div>

        <section style={{ marginTop: 48 }}>
          <h2 style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 'clamp(21px, 4vw, 26px)', fontWeight: 700, letterSpacing: '-0.01em', margin: '0 0 18px' }}>
            {t('room.otherRoomsHeading')}
          </h2>
          {relatedRooms.length > 0 ? (
            <div className="room-detail-related-grid">
              {relatedRooms.map((related) => (
                <RoomCard
                  key={related.id}
                  id={related.id}
                  name={related.room_name}
                  location={related.branch?.branch_name || t('room.branchUnset')}
                  price={formatRupiah(related.price)}
                  imageUrl={related.thumbnail || fallbackImageUrl}
                  genderType={related.gender_type}
                  status={related.room_status}
                  amenities={related.facilities.slice(0, 3).map((facility) => ({
                    icon: getFacilityIcon(facility.facility_name),
                    label: facility.facility_name,
                  }))}
                />
              ))}
            </div>
          ) : (
            <RoomDetailStateCard
              icon="meeting_room"
              title={t('rooms.emptyTitle')}
              description={t('rooms.emptyDesc')}
              compact
            />
          )}
        </section>
      </main>

      {lightboxIndex !== null && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={t('room.photoCounter', { current: lightboxIndex + 1, total: lightboxImages.length })}
          onClick={closeLightbox}
          style={{
            position: 'fixed',
            inset: 0,
            zIndex: 100,
            background: 'rgba(10, 16, 28, 0.92)',
            backdropFilter: 'blur(6px)',
            display: 'flex',
            flexDirection: 'column',
            justifyContent: 'space-between',
            padding: '16px',
          }}
        >
          <div
            onClick={(event) => event.stopPropagation()}
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: 12,
              maxWidth: 1120,
              width: '100%',
              margin: '0 auto',
              color: '#ffffff',
            }}
          >
            <div style={{ minWidth: 0 }}>
              <p style={{ margin: 0, fontSize: 15, fontWeight: 700, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                {room.room_name}
              </p>
              <p style={{ margin: '2px 0 0', fontSize: 12, color: 'rgba(255,255,255,0.75)' }}>
                {t('room.photoCounter', { current: lightboxIndex + 1, total: lightboxImages.length })}
              </p>
            </div>
            <button
              type="button"
              onClick={closeLightbox}
              aria-label={t('room.closeGallery')}
              style={{
                width: 40,
                height: 40,
                borderRadius: 999,
                border: '1px solid rgba(255,255,255,0.25)',
                background: 'rgba(255,255,255,0.1)',
                color: '#ffffff',
                display: 'inline-flex',
                alignItems: 'center',
                justifyContent: 'center',
                cursor: 'pointer',
                flexShrink: 0,
              }}
            >
              <span className="material-symbols-outlined">close</span>
            </button>
          </div>

          <div
            onClick={(event) => event.stopPropagation()}
            style={{
              position: 'relative',
              flex: 1,
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              maxWidth: 1120,
              width: '100%',
              margin: '12px auto',
              minHeight: 0,
            }}
          >
            {lightboxImages.length > 1 && (
              <button
                type="button"
                className="lightbox-nav-btn"
                style={{ left: 8 }}
                onClick={showPrevPhoto}
                aria-label={t('room.prevPhoto')}
              >
                <span className="material-symbols-outlined">chevron_left</span>
              </button>
            )}

            <img
              src={lightboxImages[lightboxIndex]}
              alt={`${room.room_name} ${lightboxIndex + 1}`}
              style={{
                maxWidth: '100%',
                maxHeight: '72vh',
                width: 'auto',
                height: 'auto',
                objectFit: 'contain',
                borderRadius: 12,
                boxShadow: '0 24px 64px rgba(0,0,0,0.45)',
              }}
            />

            {lightboxImages.length > 1 && (
              <button
                type="button"
                className="lightbox-nav-btn"
                style={{ right: 8 }}
                onClick={showNextPhoto}
                aria-label={t('room.nextPhoto')}
              >
                <span className="material-symbols-outlined">chevron_right</span>
              </button>
            )}
          </div>

          {lightboxImages.length > 1 && (
            <div
              onClick={(event) => event.stopPropagation()}
              style={{
                display: 'flex',
                justifyContent: 'center',
                gap: 8,
                overflowX: 'auto',
                padding: '4px 0 6px',
                maxWidth: 1120,
                width: '100%',
                margin: '0 auto',
              }}
            >
              {lightboxImages.map((imgUrl, idx) => (
                <button
                  key={`lb-${imgUrl}-${idx}`}
                  type="button"
                  onClick={() => setLightboxIndex(idx)}
                  aria-label={`${room.room_name} ${idx + 1}`}
                  style={{
                    width: 68,
                    height: 50,
                    padding: 0,
                    borderRadius: 8,
                    overflow: 'hidden',
                    border: idx === lightboxIndex ? '2px solid #22c55e' : '2px solid transparent',
                    opacity: idx === lightboxIndex ? 1 : 0.6,
                    cursor: 'pointer',
                    flexShrink: 0,
                    background: '#1e293b',
                  }}
                >
                  <img
                    src={imgUrl}
                    alt={`${room.room_name} thumbnail ${idx + 1}`}
                    style={{ width: '100%', height: '100%', objectFit: 'cover', display: 'block' }}
                  />
                </button>
              ))}
            </div>
          )}
        </div>
      )}

      {isApplyModalOpen && room && (
        <div
          role="dialog"
          aria-modal="true"
          style={{ position: 'fixed', inset: 0, zIndex: 80, background: 'rgba(17,28,45,0.48)', display: 'grid', placeItems: 'center', padding: 14 }}
          onClick={() => setIsApplyModalOpen(false)}
        >
          <div
            style={{ width: 'min(620px, 100%)', maxHeight: '90vh', overflowY: 'auto', background: '#fff', borderRadius: 12, padding: 20, boxShadow: '0 24px 60px rgba(17,28,45,0.24)' }}
            onClick={(event) => event.stopPropagation()}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', gap: 16, marginBottom: 18 }}>
              <div>
                <h2 style={{ margin: 0, fontFamily: 'var(--font-manrope), Manrope, sans-serif', fontSize: 22 }}>
                  {t('room.applyPageTitle')}
                </h2>
                <p style={{ margin: '6px 0 0', color: '#3d4a3d', fontSize: 14 }}>
                  {t('room.applySubtitle')}
                </p>
              </div>
              <button
                type="button"
                onClick={() => setIsApplyModalOpen(false)}
                aria-label={t('common.close')}
                style={{ border: 'none', background: '#f0f3ff', color: '#3d4a3d', borderRadius: 8, width: 36, height: 36, cursor: 'pointer', fontWeight: 800, flexShrink: 0 }}
              >
                X
              </button>
            </div>
            <RentalApplicationForm
              room={room}
              onCancel={() => setIsApplyModalOpen(false)}
              onSuccess={() => {
                setIsApplyModalOpen(false);
                router.push('/tenant/rental-applications?created=1');
              }}
            />
          </div>
        </div>
      )}
    </div>
  );
}
