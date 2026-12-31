<?php
// All the SQL for the cars table lives in this class.
class Car
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $sql = "SELECT id, name, brand, price, availability, description, (photo_data IS NOT NULL) AS hasPhoto
                FROM cars ORDER BY id";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $sql = "SELECT id, name, brand, price, availability, description, (photo_data IS NOT NULL) AS hasPhoto
                FROM cars WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $car = $stmt->fetch();

        if ($car === false) {
            return null;
        }
        return $car;
    }

    public function photo(int $id): ?string
    {
        $stmt = $this->pdo->prepare("SELECT photo_data FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetchColumn();
        return is_string($data) ? $data : null;
    }

    public function create(string $name, string $brand, int $price,
                           string $availability, string $description,
                           ?string $photo): int
    {
        $sql = "INSERT INTO cars (name, brand, price, availability, description, photo_data)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$name, $brand, $price, $availability, $description, $photo]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $brand, int $price,
                           string $availability, string $description,
                           ?string $photo): void
    {
        $sql = "UPDATE cars
                SET name = ?, brand = ?, price = ?, availability = ?,
                    description = ?, photo_data = COALESCE(?, photo_data)
                WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$name, $brand, $price, $availability, $description, $photo, $id]);
    }

    public function updateAvailability(int $id, string $availability): void
    {
        $sql = "UPDATE cars SET availability = ? WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$availability, $id]);
    }

    public function delete(int $id): void
    {
        $sql = "DELETE FROM cars WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
    }
}
