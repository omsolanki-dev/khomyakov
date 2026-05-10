<?php
/**
 * Shiprocket API Wrapper
 */

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class ShiprocketAPI {
    private $client;
    private $token;
    private $email;
    private $password;
    private $baseUrl = 'https://apiv2.shiprocket.in/v1/external/';

    public function __construct($email, $password) {
        $this->email = $email;
        $this->password = $password;
        $this->client = new Client(['base_uri' => $this->baseUrl]);
        $this->token = $this->authenticate();
    }

    /**
     * Login and get token
     */
    private function authenticate() {
        // Try to get token from cache/session first if possible
        if (isset($_SESSION['shiprocket_token']) && time() < $_SESSION['shiprocket_token_expiry']) {
            return $_SESSION['shiprocket_token'];
        }

        try {
            $response = $this->client->post('auth/login', [
                'json' => [
                    'email' => $this->email,
                    'password' => $this->password
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            if (isset($data['token'])) {
                $_SESSION['shiprocket_token'] = $data['token'];
                $_SESSION['shiprocket_token_expiry'] = time() + (24 * 3600); // 24 hours
                return $data['token'];
            }
        } catch (GuzzleException $e) {
            error_log("Shiprocket Auth Error: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Get Shipping Rates and EDD
     */
    public function getRates($pickup_pincode, $delivery_pincode, $weight, $cod = 0) {
        if (!$this->token) return null;

        try {
            $response = $this->client->get('courier/serviceability/', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token
                ],
                'query' => [
                    'pickup_postcode' => $pickup_pincode,
                    'delivery_postcode' => $delivery_pincode,
                    'weight' => $weight, // in kg
                    'cod' => $cod
                ]
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            error_log("Shiprocket Rates Error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create Order in Shiprocket
     */
    public function createOrder($orderData) {
        if (!$this->token) {
            return ['status' => false, 'message' => 'Shiprocket Authentication failed. Please check your credentials in Site Settings.'];
        }

        try {
            $response = $this->client->post('orders/create/adhoc', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token
                ],
                'json' => $orderData
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            error_log("Shiprocket Order Creation Error: " . $e->getMessage());
            
            $errorMessage = "Unknown API Error";
            if ($e->hasResponse()) {
                $errorResponse = json_decode($e->getResponse()->getBody(), true);
                $errorMessage = $errorResponse['message'] ?? $errorMessage;
                
                // If there are specific validation errors, append them
                if (!empty($errorResponse['errors'])) {
                    $details = [];
                    foreach ($errorResponse['errors'] as $field => $messages) {
                        $details[] = is_array($messages) ? implode(', ', $messages) : $messages;
                    }
                    $errorMessage .= " - Details: " . implode(' | ', $details);
                }
            }
            
            return ['status' => false, 'message' => $errorMessage];
        }
    }

    /**
     * Track Shipment by AWB
     */
    public function trackShipment($awb) {
        if (!$this->token) return null;

        try {
            $response = $this->client->get('courier/track/awb/' . $awb, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token
                ]
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            error_log("Shiprocket Tracking Error (AWB): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Track Shipment by Shipment ID
     */
    public function trackByShipmentId($shipmentId) {
        if (!$this->token) return null;

        try {
            $response = $this->client->get('courier/track/shipment/' . $shipmentId, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->token
                ]
            ]);

            return json_decode($response->getBody(), true);
        } catch (GuzzleException $e) {
            error_log("Shiprocket Tracking Error (Shipment ID): " . $e->getMessage());
            return null;
        }
    }
}
