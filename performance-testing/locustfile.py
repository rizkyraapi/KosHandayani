from __future__ import annotations

import os
import random
from typing import Any

from locust import HttpUser, between, task


API_BASE_URL = os.getenv("KOSHANDAYANI_API_BASE", "http://127.0.0.1:8000/api").rstrip("/")

TENANT_EMAIL = os.getenv("KOSHANDAYANI_TENANT_EMAIL", "test@example.com")
TENANT_PASSWORD = os.getenv("KOSHANDAYANI_TENANT_PASSWORD", "password")

OWNER_EMAIL = os.getenv("KOSHANDAYANI_OWNER_EMAIL", "")
OWNER_PASSWORD = os.getenv("KOSHANDAYANI_OWNER_PASSWORD", "")


def env_int(name: str, default: int) -> int:
    try:
        return max(0, int(os.getenv(name, str(default))))
    except ValueError:
        return default


PUBLIC_WEIGHT = env_int("KOSHANDAYANI_PUBLIC_WEIGHT", 75)
TENANT_FIXED_USERS = env_int("KOSHANDAYANI_TENANT_FIXED_USERS", 5)
OWNER_FIXED_USERS = env_int(
    "KOSHANDAYANI_OWNER_FIXED_USERS",
    2 if OWNER_EMAIL and OWNER_PASSWORD else 0,
)

ROOM_IDS: list[int] = []


def api_url(path: str) -> str:
    return f"{API_BASE_URL}/{path.lstrip('/')}"


class BaseKosHandayaniUser(HttpUser):
    """
    Base user untuk load testing KosHandayani.

    Catatan keamanan:
    - Tidak membuat pengajuan sewa.
    - Tidak membuat pembayaran.
    - Tidak menjalankan webhook Midtrans.
    - Tidak mengirim email.
    - Tidak upload file.
    - Tidak mengunduh PDF.
    - Tidak menghapus atau mengubah data bisnis.
    """

    abstract = True
    host = os.getenv("KOSHANDAYANI_FRONTEND_HOST", "http://127.0.0.1:3000")
    wait_time = between(2, 6)

    def _pick_room_id(self) -> int | None:
        if not ROOM_IDS:
            self._refresh_room_ids()

        if not ROOM_IDS:
            return None

        return random.choice(ROOM_IDS)

    def _refresh_room_ids(self) -> None:
        global ROOM_IDS

        with self.client.get(
            api_url("/rooms"),
            params={"limit": 24},
            name="PUBLIC API /rooms seed ids",
            catch_response=True,
        ) as response:
            data = self._json(response)

            if response.status_code != 200 or not isinstance(data, list):
                return

            ROOM_IDS = [
                int(room["id"])
                for room in data
                if isinstance(room, dict) and str(room.get("id", "")).isdigit()
            ]

    def _login(self, email: str, password: str, request_name: str) -> str | None:
        if not email or not password:
            return None

        payload = {
            "email": email,
            "password": password,
            "remember": False,
        }

        with self.client.post(
            api_url("/login"),
            json=payload,
            name=request_name,
            catch_response=True,
        ) as response:
            data = self._json(response)

            if response.status_code != 200:
                response.failure(f"Login gagal: HTTP {response.status_code}")
                return None

            token = self._extract_token(data)
            if not token:
                response.failure("Login berhasil tetapi token tidak ditemukan.")
                return None

            response.success()
            return token

    def _logout_token(self, token: str | None, request_name: str) -> None:
        if not token:
            return

        self.client.post(
            api_url("/logout"),
            headers=self._auth_headers(token),
            name=request_name,
        )

    @staticmethod
    def _auth_headers(token: str) -> dict[str, str]:
        return {
            "Accept": "application/json",
            "Authorization": f"Bearer {token}",
        }

    @staticmethod
    def _extract_token(data: Any) -> str | None:
        if not isinstance(data, dict):
            return None

        token = data.get("token")
        if isinstance(token, str) and token:
            return token

        nested = data.get("data")
        if isinstance(nested, dict):
            nested_token = nested.get("token")
            if isinstance(nested_token, str) and nested_token:
                return nested_token

        return None

    @staticmethod
    def _json(response: Any) -> Any:
        try:
            return response.json()
        except ValueError:
            return None


class PublicVisitor(BaseKosHandayaniUser):
    """
    Pengunjung public tidak login.

    Kelas ini mewakili mayoritas traffic: homepage, daftar kamar,
    detail kamar, dan informasi cabang.
    """

    abstract = False
    weight = PUBLIC_WEIGHT

    @task(30)
    def homepage(self) -> None:
        self.client.get("/", name="PUBLIC Frontend /")
        self.client.get(api_url("/branches"), name="PUBLIC API /branches")
        self.client.get(
            api_url("/rooms"),
            params={"limit": 24},
            name="PUBLIC API /rooms?limit=24",
        )

    @task(25)
    def room_catalog(self) -> None:
        self.client.get("/rooms", name="PUBLIC Frontend /rooms")
        self.client.get(api_url("/branches"), name="PUBLIC API /branches")
        self.client.get(api_url("/rooms"), name="PUBLIC API /rooms")

        if random.random() < 0.35:
            self.client.get(
                api_url("/rooms"),
                params={"room_status": "available", "limit": 24},
                name="PUBLIC API /rooms filtered",
            )

    @task(20)
    def room_detail(self) -> None:
        room_id = self._pick_room_id()

        if not room_id:
            self.client.get("/rooms", name="PUBLIC Frontend /rooms")
            return

        self.client.get(f"/room/{room_id}", name="PUBLIC Frontend /room/[id]")

        with self.client.get(
            api_url(f"/rooms/{room_id}"),
            name="PUBLIC API /rooms/[id]",
            catch_response=True,
        ) as response:
            detail = self._json(response)
            if response.status_code == 200 and detail:
                branch_id = detail.get("branch_id")
                if branch_id:
                    self.client.get(
                        api_url("/rooms"),
                        params={
                            "branch_id": branch_id,
                            "exclude_id": room_id,
                            "limit": 3,
                        },
                        name="PUBLIC API /rooms related",
                    )

    @task(10)
    def branch_information(self) -> None:
        self.client.get(api_url("/branches"), name="PUBLIC API /branches")


class TenantVisitor(BaseKosHandayaniUser):
    """
    Tenant login satu kali saat virtual user mulai.

    Token Sanctum digunakan ulang selama virtual user hidup.
    Logout hanya dilakukan saat virtual user selesai.
    """

    abstract = False
    fixed_count = TENANT_FIXED_USERS
    weight = 0
    token: str | None = None

    def on_start(self) -> None:
        self.token = self._login(
            email=TENANT_EMAIL,
            password=TENANT_PASSWORD,
            request_name="AUTH on_start /login tenant",
        )

    def on_stop(self) -> None:
        self._logout_token(self.token, "AUTH on_stop /logout tenant")

    @task(40)
    def dashboard(self) -> None:
        headers = self._tenant_headers()
        if not headers:
            return

        self.client.get("/tenant/dashboard", name="TENANT Frontend /tenant/dashboard")
        self.client.get(
            api_url("/my-rental-applications"),
            headers=headers,
            name="TENANT API /my-rental-applications",
        )
        self.client.get(
            api_url("/my-payments"),
            headers=headers,
            name="TENANT API /my-payments",
        )
        self.client.get(
            api_url("/rooms"),
            params={"room_status": "available", "limit": 4},
            name="TENANT API /rooms available",
        )

    @task(25)
    def payment_history(self) -> None:
        headers = self._tenant_headers()
        if not headers:
            return

        self.client.get("/tenant/riwayat", name="TENANT Frontend /tenant/riwayat")
        self.client.get(
            api_url("/my-payments"),
            headers=headers,
            name="TENANT API /my-payments",
        )
        self.client.get(
            api_url("/my-rental-applications"),
            headers=headers,
            name="TENANT API /my-rental-applications",
        )

    @task(25)
    def bills(self) -> None:
        headers = self._tenant_headers()
        if not headers:
            return

        self.client.get("/tenant/tagihan", name="TENANT Frontend /tenant/tagihan")
        self.client.get(
            api_url("/my-payments"),
            headers=headers,
            name="TENANT API /my-payments",
        )

    @task(10)
    def browse_rooms(self) -> None:
        self.client.get("/rooms", name="TENANT Frontend /rooms")
        self.client.get(
            api_url("/rooms"),
            params={"room_status": "available", "limit": 24},
            name="TENANT API /rooms available catalog",
        )

    def _tenant_headers(self) -> dict[str, str] | None:
        if self.token:
            return self._auth_headers(self.token)

        self.client.get("/login", name="TENANT no-token /login")
        return None


class OwnerVisitor(BaseKosHandayaniUser):
    """
    Owner login satu kali saat virtual user mulai.

    Default owner user dibuat sedikit agar tidak melewati throttle login
    Laravel pada local environment. Jumlahnya dapat diatur dengan
    KOSHANDAYANI_OWNER_FIXED_USERS.
    """

    abstract = False
    fixed_count = OWNER_FIXED_USERS
    weight = 0
    token: str | None = None

    def on_start(self) -> None:
        self.token = self._login(
            email=OWNER_EMAIL,
            password=OWNER_PASSWORD,
            request_name="AUTH on_start /login owner",
        )

    def on_stop(self) -> None:
        self._logout_token(self.token, "AUTH on_stop /logout owner")

    @task(40)
    def dashboard(self) -> None:
        headers = self._owner_headers()
        if not headers:
            return

        params = {"branch_id": "all"}
        self.client.get("/owner/dashboard", name="OWNER Frontend /owner/dashboard")
        self.client.get(
            api_url("/owner/dashboard"),
            params=params,
            headers=headers,
            name="OWNER API /owner/dashboard",
        )

    @task(25)
    def income(self) -> None:
        headers = self._owner_headers()
        if not headers:
            return

        self.client.get("/owner/payments", name="OWNER Frontend /owner/payments")
        self.client.get(
            api_url("/owner/payments"),
            params={"branch_id": "all"},
            headers=headers,
            name="OWNER API /owner/payments",
        )

    @task(20)
    def expenses(self) -> None:
        headers = self._owner_headers()
        if not headers:
            return

        self.client.get("/owner/expenses", name="OWNER Frontend /owner/expenses")
        self.client.get(
            api_url("/owner/expenses"),
            params={"branch_id": "all"},
            headers=headers,
            name="OWNER API /owner/expenses",
        )

    @task(15)
    def branches(self) -> None:
        headers = self._owner_headers()
        if not headers:
            return

        self.client.get("/owner/branches", name="OWNER Frontend /owner/branches")
        self.client.get(
            api_url("/owner/branches"),
            headers=headers,
            name="OWNER API /owner/branches",
        )

    def _owner_headers(self) -> dict[str, str] | None:
        if self.token:
            return self._auth_headers(self.token)

        self.client.get("/login", name="OWNER no-token /login")
        return None
