<?php
/**
 * Movie Model - Schema mới (movies, genres, movie_genres)
 */
class Movie extends Model
{
    public function getByStatus(string $status = 'now_showing', int $limit = 12, bool $includeExpired = false): array
    {
        if (!$this->db) {
            return [];
        }

        $expiredFilter = $includeExpired ? '' : ' AND (m.End_date IS NULL OR m.End_date >= CURDATE())';

        $sql = "SELECT m.Movie_ID AS id, m.Title AS title, m.Description AS description,
                       m.Poster AS image, m.Trailer AS trailer, m.Duration AS duration,
                       m.Release_date AS release_date, m.End_date AS end_date, m.Director AS director,
                       m.Actors AS cast, m.Age_rating AS age_rating, m.Status AS status,
                       '2D' AS format,
                       COALESCE(NULLIF(m.Subtitle_or_dub, ''), 'Phụ Đề Việt') AS subtitle_or_dub,
                       COALESCE(NULLIF(m.Producer, ''), 'Đang cập nhật') AS producer,
                       COALESCE(GROUP_CONCAT(g.Name SEPARATOR ', '), 'Phim rạp') AS genre_name
                FROM movies m
                LEFT JOIN movie_genres mg ON m.Movie_ID = mg.Movie_ID
                LEFT JOIN genres g ON mg.Genre_ID = g.Genre_ID
                WHERE m.Status = :status{$expiredFilter}
                GROUP BY m.Movie_ID
                ORDER BY m.Release_date DESC, m.Movie_ID DESC
                LIMIT :lim";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function search(string $keyword = '', ?int $genreId = null, string $format = ''): array
    {
        if (!$this->db) {
            return [];
        }

        $sql = "SELECT m.Movie_ID AS id, m.Title AS title, m.Description AS description,
                       m.Poster AS image, m.Trailer AS trailer, m.Duration AS duration,
                       m.Release_date AS release_date, m.End_date AS end_date, m.Director AS director,
                       m.Actors AS cast, m.Age_rating AS age_rating, m.Status AS status,
                       '2D' AS format,
                       COALESCE(NULLIF(m.Subtitle_or_dub, ''), 'Phụ Đề Việt') AS subtitle_or_dub,
                       COALESCE(NULLIF(m.Producer, ''), 'Đang cập nhật') AS producer,
                       COALESCE(GROUP_CONCAT(g.Name SEPARATOR ', '), 'Phim rạp') AS genre_name
                FROM movies m
                LEFT JOIN movie_genres mg ON m.Movie_ID = mg.Movie_ID
                LEFT JOIN genres g ON mg.Genre_ID = g.Genre_ID
                WHERE (m.End_date IS NULL OR m.End_date >= CURDATE())";
        $params = [];

        if ($keyword !== '') {
            $sql .= " AND m.Title LIKE :kw";
            $params['kw'] = '%' . $keyword . '%';
        }
        if ($genreId) {
            $sql .= " AND mg.Genre_ID = :gid";
            $params['gid'] = $genreId;
        }

        $sql .= " GROUP BY m.Movie_ID ORDER BY m.Status ASC, m.Release_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        if (!$this->db) {
            return null;
        }

        $sql = "SELECT m.Movie_ID AS id, m.Title AS title, m.Description AS description,
                       m.Poster AS image, m.Trailer AS trailer, m.Duration AS duration,
                       m.Release_date AS release_date, m.End_date AS end_date, m.Director AS director,
                       m.Actors AS cast, m.Age_rating AS age_rating, m.Status AS status,
                       '2D' AS format,
                       COALESCE(NULLIF(m.Subtitle_or_dub, ''), 'Phụ Đề Việt') AS subtitle_or_dub,
                       COALESCE(NULLIF(m.Producer, ''), 'Đang cập nhật') AS producer,
                       COALESCE(GROUP_CONCAT(g.Name SEPARATOR ', '), 'Phim rạp') AS genre_name
                FROM movies m
                LEFT JOIN movie_genres mg ON m.Movie_ID = mg.Movie_ID
                LEFT JOIN genres g ON mg.Genre_ID = g.Genre_ID
                WHERE m.Movie_ID = :id
                GROUP BY m.Movie_ID
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getGenres(): array
    {
        if (!$this->db) {
            return [];
        }
        return $this->db->query("SELECT Genre_ID AS id, Name AS name FROM genres ORDER BY Genre_ID ASC")->fetchAll();
    }
}
