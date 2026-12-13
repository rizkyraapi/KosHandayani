'use client';

import { useEffect, useMemo, useState } from 'react';
import {
  AlertCircle,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  X,
  Mail,
  Globe,
  Loader2,
  SearchX,
  type LucideIcon,
} from 'lucide-react';
import Navbar from '../../components/Navbar';
import RoomCard from '../../components/RoomCard';
import { useLanguage } from '../../contexts/LanguageContext';
import { getBranches, getRooms } from '../../lib/api';
import type { ApiBranch, ApiRoom } from '../../lib/api';

type Amenity = { icon: string; label: string };

const fallbackRoomImages = [
  'https://images.pexels.com/photos/1457842/pexels-photo-1457842.jpeg?auto=compress&cs=tinysrgb&w=600',
  'https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg?auto=compress&cs=tinysrgb&w=600',
  'https://images.pexels.com/photos/164595/pexels-photo-164595.jpeg?auto=compress&cs=tinysrgb&w=600',
];

type ListingRoom = {
  id: number;
  image: string;
  branch: string;
  branchId: number | null;
  name: string;
  amenities: Amenity[];
  genderType: 'male' | 'female' | 'mixed';
  roomStatus: 'available' | 'occupied' | 'maintenance';
  price: string;
  priceValue: number;
};

function getAvailabilityRank(status: ApiRoom['room_status']) {
  if (status === 'available') return 0;
  if (status === 'maintenance') return 1;
  return 2;
}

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

function getRoomAmenities(room: ApiRoom): Amenity[] {
  if (room.facilities.length > 0) {
    return room.facilities.slice(0, 3).map((facility) => ({
      icon: getFacilityIcon(facility.facility_name || facility.name || ''),
      label: facility.facility_name || facility.name || '',
    }));
  }

  return [
    { icon: 'wifi', label: 'WiFi' },
    { icon: 'ac_unit', label: 'AC' },
    { icon: 'bathroom', label: 'KM Dalam' },
  ];
}

function mapRoomToListing(room: ApiRoom, index: number, branchFallback: string): ListingRoom {
  return {
    id: room.id,
    image: room.thumbnail || fallbackRoomImages[index % fallbackRoomImages.length],
    branch: room.branch?.branch_name || branchFallback,
    branchId: room.branch_id,
    name: room.room_name || room.name,
    amenities: getRoomAmenities(room),
    genderType: room.gender_type,
    roomStatus: room.room_status,
    price: formatRupiah(room.price),
    priceValue: room.price,
  };
}

function ListingStateCard({
  icon: Icon,
  title,
  description,
  tone = 'default',
  loading = false,
}: {
  icon: LucideIcon;
  title: string;
  description: string;
  tone?: 'default' | 'error';
  loading?: boolean;
}) {
  return (
    <div className="w-full rounded-2xl border border-dashed border-[#bccbb9] bg-white px-6 py-14 text-center">
      <span
        className={`mx-auto inline-flex h-14 w-14 items-center justify-center rounded-2xl ${
          tone === 'error' ? 'bg-red-50 text-red-700' : 'bg-[#e7eeff] text-[#006e2f]'
        }`}
      >
        <Icon className={loading ? 'animate-spin' : ''} size={24} />
      </span>
      <h3 className="mt-4 text-xl font-extrabold tracking-[-0.02em] text-[#111c2d]">
        {title}
      </h3>
      <p className="mx-auto mt-2 max-w-lg text-sm leading-6 text-[#3d4a3d]">
        {description}
      </p>
    </div>
  );
}

function StyledSelect({
  value,
  onChange,
  options,
  className = '',
}: {
  value: string;
  onChange: (v: string) => void;
  options: { value: string; label: string }[];
  className?: string;
}) {
  return (
    <div className={`relative ${className}`}>
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="appearance-none w-full h-full bg-[#f0f3ff] border-0 rounded-lg px-3 pr-8 text-[#111c2d] text-sm leading-5 font-normal cursor-pointer focus:outline-none focus:ring-2 focus:ring-green-500"
        style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}
      >
        {options.map((opt) => (
          <option key={opt.value} value={opt.value}>
            {opt.label}
          </option>
        ))}
      </select>
      <ChevronDown
        size={14}
        className="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#111c2d] pointer-events-none"
      />
    </div>
  );
}

export default function Page() {
  const { locale, t } = useLanguage();
  const [apiRooms, setApiRooms] = useState<ApiRoom[]>([]);
  const [branches, setBranches] = useState<ApiBranch[]>([]);
  const [isLoadingRooms, setIsLoadingRooms] = useState(true);
  const [roomsError, setRoomsError] = useState('');
  const [branch, setBranch] = useState('semua-cabang');
  const [activeGenderType, setActiveGenderType] = useState('semua');
  const [activeRoomStatus, setActiveRoomStatus] = useState('semua');
  const [priceMin, setPriceMin] = useState('');
  const [priceMax, setPriceMax] = useState('');
  const [sortBy, setSortBy] = useState('harga-termurah');
  const [activePage, setActivePage] = useState(1);
  const roomsPerPage = 6;

  useEffect(() => {
    let isMounted = true;

    async function loadRooms() {
      try {
        setIsLoadingRooms(true);
        setRoomsError('');

        const [data, branchData] = await Promise.all([getRooms(), getBranches()]);

        if (isMounted) {
          setApiRooms(data);
          setBranches(branchData);
        }
      } catch (error) {
        if (isMounted) {
          setRoomsError(error instanceof Error ? error.message : t('rooms.errorTitle'));
        }
      } finally {
        if (isMounted) {
          setIsLoadingRooms(false);
        }
      }
    }

    loadRooms();

    return () => {
      isMounted = false;
    };
  }, [t]);

  const branchFallback = t('room.branchUnset');
  const allRooms = useMemo(
    () => apiRooms.map((room, index) => mapRoomToListing(room, index, branchFallback)),
    [apiRooms, branchFallback],
  );
  const branchOptions = useMemo(
    () => [
      { value: 'semua-cabang', label: t('rooms.allBranches') },
      ...branches.map((branchItem) => ({
        value: String(branchItem.id),
        label: branchItem.branch_name,
      })),
    ],
    [branches, t],
  );
  const filteredRooms = useMemo(() => {
    const min = priceMin ? Number(priceMin) : null;
    const max = priceMax ? Number(priceMax) : null;
    const filtered = allRooms.filter((room) => {
      const matchesBranch = branch === 'semua-cabang' || String(room.branchId) === branch;
      const matchesGenderType = activeGenderType === 'semua' || room.genderType === activeGenderType;
      const matchesRoomStatus = activeRoomStatus === 'semua' || room.roomStatus === activeRoomStatus;
      const matchesMinPrice = min === null || room.priceValue >= min;
      const matchesMaxPrice = max === null || room.priceValue <= max;

      return matchesBranch && matchesGenderType && matchesRoomStatus && matchesMinPrice && matchesMaxPrice;
    });

    return [...filtered].sort((a, b) => {
      const availabilityDiff = getAvailabilityRank(a.roomStatus) - getAvailabilityRank(b.roomStatus);
      if (availabilityDiff !== 0) {
        return availabilityDiff;
      }

      if (sortBy === 'harga-termahal') {
        return b.priceValue - a.priceValue;
      }

      if (sortBy === 'terbaru') {
        return b.id - a.id;
      }

      return a.priceValue - b.priceValue;
    });
  }, [activeGenderType, activeRoomStatus, allRooms, branch, priceMax, priceMin, sortBy]);
  const totalPages = Math.max(1, Math.ceil(filteredRooms.length / roomsPerPage));
  const currentPage = Math.min(activePage, totalPages);
  const visibleRooms = filteredRooms.slice((currentPage - 1) * roomsPerPage, currentPage * roomsPerPage);
  const visiblePages = Array.from({ length: totalPages }, (_, index) => index + 1);
  const infoLinks = [t('common.aboutUs'), t('common.help')];
  const legalLinks = [t('common.terms'), t('common.privacy')];

  return (
    <div
      className="flex flex-col items-start w-full min-h-screen"
      style={{ backgroundColor: '#f9f9ff', fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}
    >
      {/* ── Navbar ─────────────────────────────────────────────────── */}
      <Navbar />

      {/* ── Main content wrapper ────────────────────────────────────── */}
      <div className="w-full max-w-7xl mx-auto flex flex-col gap-10 md:gap-12 px-6 md:px-8 pt-10 pb-20">
        {/* ── Page Header ──────────────────────────────────────────── */}
        <div className="flex flex-col items-start gap-2 w-full">
          <h1
            className="font-extrabold text-[#111c2d] text-4xl md:text-5xl tracking-[-1.2px] leading-tight"
            style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}
          >
            {t('rooms.title')}
          </h1>
          <p className="text-[#3d4a3d] text-base md:text-lg leading-7 max-w-2xl">
            {t('rooms.subtitle')}
          </p>
        </div>

        {/* ── Content Grid: Sidebar + Listing ──────────────────────── */}
        <div className="flex flex-col lg:grid lg:grid-cols-12 gap-8 w-full items-start">
          {/* Filter Sidebar */}
          <aside className="lg:col-span-3 w-full flex flex-col items-start gap-8 p-6 bg-white rounded-xl shadow-[0px_1px_2px_rgba(0,0,0,0.05)] self-start">
            {/* Branch filter */}
            <div className="flex flex-col items-start gap-3 w-full">
              <span className="text-[#3d4a3d] text-sm tracking-[0.7px] leading-5 uppercase">
                {t('rooms.filterBranch')}
              </span>
              <StyledSelect
                className="w-full h-12"
                value={branch}
                onChange={(value) => { setBranch(value); setActivePage(1); }}
                options={branchOptions}
              />
            </div>

            <div className="flex flex-col items-start gap-3 w-full">
              <span className="text-[#3d4a3d] text-sm tracking-[0.7px] leading-5 uppercase">
                {t('rooms.filterType')}
              </span>
              <StyledSelect
                className="w-full h-12"
                value={activeGenderType}
                onChange={(value) => { setActiveGenderType(value); setActivePage(1); }}
                options={[
                  { value: 'semua', label: t('rooms.allTypes') },
                  { value: 'male', label: t('room.genderMale') },
                  { value: 'female', label: t('room.genderFemale') },
                  { value: 'mixed', label: t('room.genderMixed') },
                ]}
              />
            </div>

            <div className="flex flex-col items-start gap-3 w-full">
              <span className="text-[#3d4a3d] text-sm tracking-[0.7px] leading-5 uppercase">
                {t('rooms.filterStatus')}
              </span>
              <StyledSelect
                className="w-full h-12"
                value={activeRoomStatus}
                onChange={(value) => { setActiveRoomStatus(value); setActivePage(1); }}
                options={[
                  { value: 'semua', label: t('rooms.allStatuses') },
                  { value: 'available', label: t('room.available') },
                  { value: 'occupied', label: t('room.occupied') },
                  { value: 'maintenance', label: t('room.maintenance') },
                ]}
              />
            </div>

            <div className="flex flex-col items-start gap-3 w-full">
              <span className="text-[#3d4a3d] text-sm tracking-[0.7px] leading-5 uppercase">
                {t('rooms.filterPrice')}
              </span>
              <input
                value={priceMin}
                onChange={(event) => { setPriceMin(event.target.value); setActivePage(1); }}
                type="number"
                min={0}
                placeholder={locale === 'en' ? 'Minimum price' : 'Harga minimum'}
                className="w-full h-12 bg-[#f0f3ff] border-0 rounded-lg px-3 text-[#111c2d] text-sm focus:outline-none focus:ring-2 focus:ring-green-500"
              />
              <input
                value={priceMax}
                onChange={(event) => { setPriceMax(event.target.value); setActivePage(1); }}
                type="number"
                min={0}
                placeholder={locale === 'en' ? 'Maximum price' : 'Harga maksimum'}
                className="w-full h-12 bg-[#f0f3ff] border-0 rounded-lg px-3 text-[#111c2d] text-sm focus:outline-none focus:ring-2 focus:ring-green-500"
              />
            </div>

            {/* Action buttons */}
            <div className="flex flex-col items-start gap-3 pt-4 w-full">
              <button
                type="button"
                onClick={() => setActivePage(1)}
                className="w-full py-3 rounded-lg text-white text-base text-center leading-6 font-normal border-0 shadow-md transition-opacity hover:opacity-90"
                style={{
                  background: 'linear-gradient(178deg, rgba(0,110,47,1) 0%, rgba(34,197,94,1) 100%)',
                }}
              >
                {locale === 'en' ? 'Apply Filters' : 'Terapkan Filter'}
              </button>
              <button
                onClick={() => {
                  setActiveGenderType('semua');
                  setActiveRoomStatus('semua');
                  setBranch('semua-cabang');
                  setPriceMin('');
                  setPriceMax('');
                  setSortBy('harga-termurah');
                }}
                className="w-full py-2 rounded-lg text-[#006e2f] text-sm text-center leading-5 font-normal bg-transparent border-0 cursor-pointer hover:bg-green-50 transition-colors"
              >
                {t('rooms.resetFilter')}
              </button>
            </div>
          </aside>

          {/* Room Listing */}
          <div className="lg:col-span-9 flex flex-col items-start gap-8 w-full">
            {/* Sort bar */}
            <div className="flex items-center justify-between w-full flex-wrap gap-3">
              <div>
                <span className="text-base leading-6 font-semibold text-[#111c2d]">
                  {t('rooms.showingRooms', { count: filteredRooms.length })}
                </span>
                <p className="text-xs text-[#3d4a3d] mt-1">
                  {t('rooms.availableFirstNote')}
                </p>
              </div>
              <div className="flex items-center gap-3">
                <span className="font-medium text-[#3d4a3d] text-sm leading-5 whitespace-nowrap">
                  {t('rooms.sortLabel')}:
                </span>
                <StyledSelect
                  className="w-40 h-9"
                  value={sortBy}
                  onChange={(value) => { setSortBy(value); setActivePage(1); }}
                  options={[
                    { value: 'harga-termurah', label: t('rooms.sortLowestPrice') },
                    { value: 'harga-termahal', label: t('rooms.sortHighestPrice') },
                    { value: 'terbaru', label: t('rooms.sortNewest') },
                  ]}
                />
              </div>
            </div>

            {/* Room cards */}
            {isLoadingRooms ? (
              <ListingStateCard
                icon={Loader2}
                title={t('rooms.loadingTitle')}
                description={t('rooms.loadingDesc')}
                loading
              />
            ) : roomsError ? (
              <ListingStateCard
                icon={AlertCircle}
                title={t('rooms.errorTitle')}
                description={t('home.errorRoomsDesc', { error: roomsError })}
                tone="error"
              />
            ) : visibleRooms.length > 0 ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6 w-full">
                {visibleRooms.map((room) => (
                  <RoomCard
                    key={room.id}
                    id={room.id}
                    name={room.name}
                    location={room.branch}
                    price={room.price}
                    imageUrl={room.image}
                    genderType={room.genderType}
                    status={room.roomStatus}
                    amenities={room.amenities}
                  />
                ))}
              </div>
            ) : (
              <ListingStateCard
                icon={SearchX}
                title={t('rooms.emptyTitle')}
                description={t('rooms.emptyDesc')}
              />
            )}

            {/* Pagination */}
            {totalPages > 1 && (
            <div className="flex items-center justify-center gap-2 pt-8 w-full">
              <button
                onClick={() => setActivePage(Math.max(1, currentPage - 1))}
                className="w-10 h-10 flex items-center justify-center rounded-full bg-white border-0 cursor-pointer hover:bg-slate-50 transition-colors shadow-sm"
              >
                <ChevronLeft size={16} className="text-slate-600" />
              </button>
              {visiblePages.map((page) => (
                <button
                  key={page}
                  onClick={() => setActivePage(page)}
                  className={`w-10 h-10 rounded-full flex items-center justify-center text-base leading-6 border-0 cursor-pointer transition-colors ${
                    currentPage === page
                      ? 'bg-green-500 text-[#004b1e] font-normal shadow-md'
                      : 'bg-white font-medium text-[#3d4a3d] hover:bg-slate-50'
                  }`}
                >
                  {page}
                </button>
              ))}
              <button
                onClick={() => setActivePage(Math.min(totalPages, currentPage + 1))}
                className="w-10 h-10 flex items-center justify-center rounded-full bg-white border-0 cursor-pointer hover:bg-slate-50 transition-colors shadow-sm"
              >
                <ChevronRight size={16} className="text-slate-600" />
              </button>
            </div>
            )}
          </div>
        </div>
      </div>

      {/* ── Footer ─────────────────────────────────────────────────── */}
      <footer id="bantuan" className="flex flex-col items-start gap-12 px-6 md:px-8 py-12 w-full bg-slate-50 mt-auto">
        <div className="max-w-7xl w-full mx-auto grid grid-cols-1 sm:grid-cols-2 gap-12">
          {/* Brand info */}
          <div className="flex flex-col items-start gap-4">
            <p
              className="font-bold text-slate-900 text-lg leading-7"
              style={{ fontFamily: 'var(--font-manrope), Manrope, sans-serif' }}
            >
              KosHandayani
            </p>
            <p className="text-slate-500 text-sm leading-5 max-w-sm">
              {t('home.heroSubtitle')}
            </p>
            <div className="flex items-center gap-4">
              <span aria-hidden="true" className="text-slate-400">
                <X size={18} />
              </span>
              <span aria-hidden="true" className="text-slate-400">
                <Mail size={18} />
              </span>
            </div>
          </div>

          {/* Links */}
          <div className="grid grid-cols-2 gap-8">
            <div className="flex flex-col items-start gap-4">
              <span className="text-[#111c2d] text-sm tracking-[1.4px] leading-5 uppercase">
                {locale === 'en' ? 'INFORMATION' : 'INFORMASI'}
              </span>
              <div className="flex flex-col gap-2">
                {infoLinks.map((link) => (
                  <span key={link} className="text-slate-500 text-sm leading-5">
                    {link}
                  </span>
                ))}
              </div>
            </div>
            <div className="flex flex-col items-start gap-4">
              <span className="text-[#111c2d] text-sm tracking-[1.4px] leading-5 uppercase">
                {locale === 'en' ? 'LEGAL' : 'LEGALITAS'}
              </span>
              <div className="flex flex-col gap-2">
                {legalLinks.map((link) => (
                  <span key={link} className="text-slate-500 text-sm leading-5">
                    {link}
                  </span>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* Bottom bar */}
        <div className="max-w-7xl w-full mx-auto flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-8 border-t border-slate-200">
          <p className="text-slate-500 text-sm leading-5">
            {t('common.footerCopyright')}
          </p>
          <div className="flex items-center gap-1">
            <Globe size={14} className="text-slate-400" />
            <span className="text-slate-400 text-xs leading-4">
              {locale === 'en' ? 'English' : 'Indonesia'}
            </span>
          </div>
        </div>
      </footer>
    </div>
  );
}
