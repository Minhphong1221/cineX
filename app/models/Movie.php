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
                       m.Poster AS image, m.Source_url AS source_url, m.Trailer AS trailer, m.Duration AS duration,
                       m.Release_date AS release_date, m.End_date AS end_date, m.Director AS director,
                       m.Actors AS cast, m.Age_rating AS age_rating, m.Status AS status,
                       COALESCE((SELECT GROUP_CONCAT(DISTINCT st.Format ORDER BY st.Format SEPARATOR '/') FROM showtimes st WHERE st.Movie_ID=m.Movie_ID AND st.Status='scheduled'), '2D') AS format,
                       COALESCE(NULLIF(m.Subtitle_or_dub, ''), 'Đang cập nhật') AS subtitle_or_dub,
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

    /** Sắp xếp giá theo suất còn mở bán, đánh giá theo bình luận công khai. */
    public function search(string $keyword = '', ?int $genreId = null, string $format = '', string $sort = ''): array
    {
        if (!$this->db) return [];

        // All filters use the same eligible showtimes as quick booking/detail pages.
        // SQL aliases only, never interpolate user-supplied sort/format into SQL.
        $params = [];
        $formatWhere = '';
        if ($format !== '') {
            // Legacy compound format 2D/IMAX remains searchable under both labels.
            $formatWhere = " AND FIND_IN_SET(REPLACE(UPPER(:format),' ',''), REPLACE(REPLACE(UPPER(st.Format),' ',''),'/',',')) > 0";
            $params['format'] = $format;
        }
        $sql = "SELECT m.Movie_ID AS id, m.Title AS title, m.Description AS description,
                       m.Poster AS image, m.Source_url AS source_url, m.Trailer AS trailer, m.Duration AS duration,
                       m.Release_date AS release_date, m.End_date AS end_date, m.Director AS director,
                       m.Actors AS cast, m.Age_rating AS age_rating, m.Status AS status,
                       COALESCE(av.formats, 'Chưa có suất') AS format,
                       COALESCE(NULLIF(m.Subtitle_or_dub, ''), 'Đang cập nhật') AS subtitle_or_dub,
                       COALESCE(NULLIF(m.Producer, ''), 'Đang cập nhật') AS producer,
                       COALESCE((SELECT GROUP_CONCAT(g.Name ORDER BY g.Name SEPARATOR ', ') FROM movie_genres mg JOIN genres g ON g.Genre_ID=mg.Genre_ID WHERE mg.Movie_ID=m.Movie_ID), 'Phim rạp') AS genre_name,
                       av.min_price, rv.avg_rating, COALESCE(rv.review_count,0) AS review_count
                FROM movies m
                LEFT JOIN (
                    SELECT st.Movie_ID, MIN(st.Ticket_price) AS min_price,
                           GROUP_CONCAT(DISTINCT st.Format ORDER BY st.Format SEPARATOR '/') AS formats
                    FROM showtimes st JOIN movies sm ON sm.Movie_ID=st.Movie_ID
                    JOIN rooms r ON r.Room_ID=st.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID
                    WHERE st.Status='scheduled' AND st.Start_time>NOW()
                        AND sm.Status='now_showing' AND r.Status=1 AND c.Status=1
                        AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID)
                        AND (sm.Release_date IS NULL OR sm.Release_date<=DATE(st.Start_time))
                        AND (sm.End_date IS NULL OR sm.End_date>=DATE(st.Start_time)){$formatWhere}
                    GROUP BY st.Movie_ID
                ) av ON av.Movie_ID=m.Movie_ID
                LEFT JOIN (
                    SELECT Movie_ID, AVG(Rating) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews WHERE Status=1 AND Rating BETWEEN 1 AND 5 GROUP BY Movie_ID
                ) rv ON rv.Movie_ID=m.Movie_ID
                WHERE (m.End_date IS NULL OR m.End_date>=CURDATE())
                  AND m.Status IN ('now_showing','coming_soon')";
        if ($keyword !== '') {
            $sql .= " AND m.Title LIKE :kw";
            $params['kw'] = '%' . $keyword . '%';
        }
        if ($genreId !== null && $genreId > 0) {
            $sql .= " AND EXISTS(SELECT 1 FROM movie_genres mg WHERE mg.Movie_ID=m.Movie_ID AND mg.Genre_ID=:gid)";
            $params['gid'] = $genreId;
        }
        if ($format !== '') $sql .= " AND av.Movie_ID IS NOT NULL";

        $orderBy = match ($sort) {
            'az' => 'm.Title ASC, m.Movie_ID ASC',
            'za' => 'm.Title DESC, m.Movie_ID ASC',
            'price_asc' => 'av.min_price IS NULL ASC, av.min_price ASC, m.Title ASC, m.Movie_ID ASC',
            'price_desc' => 'av.min_price IS NULL ASC, av.min_price DESC, m.Title ASC, m.Movie_ID ASC',
            'rating' => 'rv.avg_rating IS NULL ASC, rv.avg_rating DESC, rv.review_count DESC, m.Title ASC, m.Movie_ID ASC',
            default => "CASE WHEN m.Status='now_showing' THEN 0 ELSE 1 END, m.Release_date DESC, m.Movie_ID DESC",
        };
        $stmt = $this->db->prepare($sql . ' ORDER BY ' . $orderBy);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        if (!$this->db) {
            return null;
        }

        $sql = "SELECT m.Movie_ID AS id, m.Title AS title, m.Description AS description,
                       m.Poster AS image, m.Source_url AS source_url, m.Trailer AS trailer, m.Duration AS duration,
                       m.Release_date AS release_date, m.End_date AS end_date, m.Director AS director,
                       m.Actors AS cast, m.Age_rating AS age_rating, m.Status AS status,
                       COALESCE((SELECT GROUP_CONCAT(DISTINCT st.Format ORDER BY st.Format SEPARATOR '/') FROM showtimes st WHERE st.Movie_ID=m.Movie_ID AND st.Status='scheduled'), '2D') AS format,
                       COALESCE(NULLIF(m.Subtitle_or_dub, ''), 'Đang cập nhật') AS subtitle_or_dub,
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

    public function getTopMovies(): array
    {
        if(!$this->db) return [];
        // Ticket-line gross revenue, excluding food and cancelled/unpaid bookings.
        return $this->db->query("SELECT m.Movie_ID AS id,m.Title AS title,m.Poster AS image,COUNT(d.BookingDetail_ID) AS sold,SUM(d.Price) AS revenue
           FROM movies m JOIN showtimes s ON s.Movie_ID=m.Movie_ID JOIN bookings b ON b.Showtime_ID=s.Showtime_ID
           JOIN booking_details d ON d.Booking_ID=b.Booking_ID
           WHERE b.Status='confirmed' AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid')
           GROUP BY m.Movie_ID,m.Title,m.Poster HAVING COUNT(d.BookingDetail_ID)>0
           ORDER BY revenue DESC,sold DESC,m.Movie_ID LIMIT 10")->fetchAll();
    }

    public function getGenres(): array
    {
        if (!$this->db) {
            return [];
        }
        return $this->db->query("SELECT Genre_ID AS id, Name AS name FROM genres ORDER BY Genre_ID ASC")->fetchAll();
    }
}
