/*
  Warnings:

  - You are about to drop the `BoardItem` table. If the table is not empty, all the data it contains will be lost.

*/
-- DropTable
DROP TABLE "BoardItem";
-- CreateEnum
CREATE TYPE "UserDeliveriesStatus" AS ENUM ('Offer', 'Accepted', 'Rejected', 'Completed', 'Cancelled', 'OnPickupLocation', 'StartDelivery', 'OnDeliveryRoute', 'UnableToDeliver', 'CompletedWithIssues');

-- CreateTable
CREATE TABLE "deliveries" (
    "id" SERIAL NOT NULL,
    "byUserId" INTEGER NOT NULL,
    "byBusinessId" INTEGER,
    "IsPickupOnBussiness" BOOLEAN NOT NULL DEFAULT false,
    "pickupAddress" VARCHAR(50),
    "pickupCity" VARCHAR(50),
    "pickupState" VARCHAR(50),
    "pickupCountry" VARCHAR(50),
    "pickupZip" VARCHAR(10),
    "pickupHouseNumber" VARCHAR(10),
    "pickupHouseFloor" VARCHAR(10),
    "pickupApartmentNumber" VARCHAR(10),
    "pickupAddressNotes" VARCHAR(500),
    "pickupHasElevator" BOOLEAN NOT NULL DEFAULT false,
    "pickupHasParking" BOOLEAN NOT NULL DEFAULT false,
    "numberOfPackages" INTEGER NOT NULL,
    "numberOfPallets" INTEGER NOT NULL,
    "content" TEXT NOT NULL,
    "initialPrice" DOUBLE PRECISION NOT NULL,
    "allowCounterOffer" BOOLEAN NOT NULL DEFAULT true,
    "publishAt" TIMESTAMP(3) NOT NULL,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "deliveryStatus" "UserDeliveriesStatus" NOT NULL DEFAULT 'Offer',

    CONSTRAINT "deliveries_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "deliveries_images" (
    "id" SERIAL NOT NULL,
    "publishItemId" INTEGER NOT NULL,
    "imageUrl" VARCHAR(255) NOT NULL,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT "deliveries_images_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "deliveries_drop_off" (
    "id" SERIAL NOT NULL,
    "deliveryId" INTEGER NOT NULL,
    "address" VARCHAR(50),
    "city" VARCHAR(50),
    "state" VARCHAR(50),
    "country" VARCHAR(50),
    "zip" VARCHAR(10),
    "houseNumber" VARCHAR(10),
    "houseFloor" VARCHAR(10),
    "apartmentNumber" VARCHAR(10),
    "addressNotes" VARCHAR(500),
    "hasElevator" BOOLEAN NOT NULL DEFAULT false,
    "hasParking" BOOLEAN NOT NULL DEFAULT false,
    "contactName" VARCHAR(50),
    "contactPhone" VARCHAR(50),
    "contactEmail" VARCHAR(50),
    "contactNotes" VARCHAR(500),
    "position" SMALLINT NOT NULL DEFAULT 0,
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT "deliveries_drop_off_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "user_deliveries" (
    "id" SERIAL NOT NULL,
    "userId" INTEGER NOT NULL,
    "deliveryId" INTEGER NOT NULL,
    "offerPrice" DOUBLE PRECISION NOT NULL,
    "acceptedPriceFromDeliveryOwner" BOOLEAN NOT NULL DEFAULT false,
    "acceptedPriceFromDeliveryUser" BOOLEAN NOT NULL DEFAULT false,
    "status" "UserDeliveriesStatus" NOT NULL DEFAULT 'Offer',
    "rate" SMALLINT DEFAULT 3,
    "feedback" VARCHAR(500),
    "createdAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updatedAt" TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT "user_deliveries_pkey" PRIMARY KEY ("id")
);

-- AddForeignKey
ALTER TABLE "deliveries" ADD CONSTRAINT "deliveries_byUserId_fkey" FOREIGN KEY ("byUserId") REFERENCES "user"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "deliveries" ADD CONSTRAINT "deliveries_byBusinessId_fkey" FOREIGN KEY ("byBusinessId") REFERENCES "business"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "deliveries_images" ADD CONSTRAINT "deliveries_images_publishItemId_fkey" FOREIGN KEY ("publishItemId") REFERENCES "deliveries"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "deliveries_drop_off" ADD CONSTRAINT "deliveries_drop_off_deliveryId_fkey" FOREIGN KEY ("deliveryId") REFERENCES "deliveries"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "user_deliveries" ADD CONSTRAINT "user_deliveries_userId_fkey" FOREIGN KEY ("userId") REFERENCES "user"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "user_deliveries" ADD CONSTRAINT "user_deliveries_deliveryId_fkey" FOREIGN KEY ("deliveryId") REFERENCES "deliveries"("id") ON DELETE CASCADE ON UPDATE CASCADE;
