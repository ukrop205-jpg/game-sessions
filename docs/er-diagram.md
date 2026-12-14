# ER-діаграма

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : submits
    CATEGORIES ||--o{ GAME_SESSIONS : groups
    GAME_SESSIONS ||--o{ BOOKINGS : receives

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_admin
    }
    CATEGORIES {
        bigint id PK
        string name UK
    }
    GAME_SESSIONS {
        bigint id PK
        bigint category_id FK
        string title
        text description
        datetime starts_at
        int capacity
        string status
        string image_path
    }
    BOOKINGS {
        bigint id PK
        bigint game_session_id FK
        bigint user_id FK
        string roster_position
        timestamp cancelled_at
    }
```

У `bookings` діє складене обмеження унікальності для `game_session_id` та `user_id`.

Поле `roster_position` зберігає код команди й ігрової ролі. Для старих заявок поле може бути порожнім.
