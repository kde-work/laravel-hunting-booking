<?php

namespace App\Http\Controllers;

use App\Application\Hunting\CreateBookingService;
use App\Domain\Hunting\Exceptions\GuideNotAvailableException;
use App\Domain\Hunting\Exceptions\InvalidGuideException;
use App\Domain\Hunting\ValueObjects\Participants;
use App\Http\Requests\CreateBookingRequest;
use App\Http\Resources\BookingResource;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function __construct(private CreateBookingService $bookingService)
    {
    }

    // Создать новое бронирование охотничьего тура
    public function store(CreateBookingRequest $request)
    {
        try {
            $booking = $this->bookingService->execute($request->validated());
            
            return response()->json(
                new BookingResource($booking),
                Response::HTTP_CREATED
            );
        } catch (InvalidGuideException $e) {
            return response()->json(
                ['message' => $e->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        } catch (GuideNotAvailableException $e) {
            return response()->json(
                ['message' => $e->getMessage()],
                Response::HTTP_CONFLICT
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(
                ['message' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }
}
