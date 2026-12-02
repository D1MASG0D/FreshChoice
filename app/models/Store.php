<?php
/**
 * The three supermarkets (table: store).
 * The database calls the key store_id; the app keeps using id.
 */
class Store extends Model
{
    /** All stores, alphabetical, for the filter and the form dropdowns. */
    public function all(): array
    {
        return $this->rows(
            'SELECT store_id AS id, name, address, min_staff FROM store ORDER BY name'
        );
    }

    /** One store, or null when the id does not exist. */
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT store_id AS id, name, address, min_staff FROM store WHERE store_id = :id',
            ['id' => $id]
        );
    }
}
