import React, { useState } from 'react';
import { Image, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import {
    CheckCircle2,
    Star,
    MapPin,
    Heart,
    Building2,
} from 'lucide-react-native';
import { PropertyCard as PropertyCardType } from '../api/types';
import { resolveApiOrigin } from '../api/client';
import {
    formatPropertyDistance,
    resolveStartingPrice,
} from '../utils/discovery';
import { Colors } from '../theme/colors';
import { BorderRadius, Shadows, Spacing } from '../theme/spacing';
import { Typography } from '../theme/typography';
import { CategoryBadge } from './CategoryBadge';

interface Props {
    property: PropertyCardType;
    onPress: () => void;
    isWishlisted?: boolean;
    onToggleWishlist?: (propertyId: number) => void;
}

const PROPERTY_IMAGE_HEIGHT = 190;
const WISHLIST_BUTTON_SIZE = 48;

export const PropertyCard = React.memo(function PropertyCard({
    property,
    onPress,
    isWishlisted = false,
    onToggleWishlist,
}: Props) {
    const [localWishlisted, setLocalWishlisted] = useState(isWishlisted);
    const effectiveWishlisted = onToggleWishlist
        ? isWishlisted
        : localWishlisted;

    const startingPrice = resolveStartingPrice(property);
    const distanceText = formatPropertyDistance(property);

    const baseUrl = resolveApiOrigin();

    const rawImage = property.cover_image_url || '';

    const imageUri = rawImage.startsWith('http')
        ? rawImage
        : rawImage
          ? `${baseUrl}${rawImage.startsWith('/') ? '' : '/'}${rawImage}`
          : null;

    const hasReviews =
        property.rating_average > 0 && property.reviews_count > 0;

    return (
        <View style={styles.container}>
            <TouchableOpacity
                activeOpacity={0.9}
                onPress={onPress}
                testID={`property-card-${property.id}`}
                accessibilityLabel={`View property ${property.name}`}
                accessibilityRole="button"
            >
                <View style={styles.imageContainer}>
                    {imageUri ? (
                        <Image
                            source={{ uri: imageUri }}
                            style={styles.image}
                            resizeMode="cover"
                        />
                    ) : (
                        <View style={styles.imagePlaceholder}>
                            <Building2 size={44} color={Colors.gray400} />
                        </View>
                    )}
                    {property.is_verified ? (
                        <View style={styles.verifiedBadge}>
                            <CheckCircle2
                                size={12}
                                color={Colors.successText}
                                style={styles.badgeIcon}
                            />
                            <Text style={styles.verifiedText}>Verified</Text>
                        </View>
                    ) : null}
                    {hasReviews ? (
                        <View style={styles.ratingBadge}>
                            <Star
                                size={11}
                                color={Colors.softPeach}
                                fill={Colors.softPeach}
                                style={styles.badgeIcon}
                            />
                            <Text style={styles.ratingText}>
                                {property.rating_average.toFixed(1)}
                            </Text>
                        </View>
                    ) : null}
                </View>

                <View style={styles.details}>
                    <View style={styles.categoryLocalityRow}>
                        <CategoryBadge category={property.category} size="sm" />
                        <View style={styles.localityRow}>
                            <MapPin
                                size={12}
                                color={Colors.coralPrimary}
                                style={{ marginRight: 3 }}
                            />
                            <Text style={styles.locality} numberOfLines={1}>
                                {property.locality ||
                                    property.city?.name ||
                                    'Location not provided'}
                                {distanceText ? ` • ${distanceText}` : ''}
                            </Text>
                        </View>
                    </View>

                    <View style={styles.titleRatingRow}>
                        <Text numberOfLines={1} style={styles.name}>
                            {property.name}
                        </Text>
                        {hasReviews ? (
                            <Text style={styles.reviewsCountText}>
                                ({property.reviews_count} reviews)
                            </Text>
                        ) : null}
                    </View>

                    <View style={styles.amenityChipsRow}>
                        {property.food_provided ? (
                            <View style={styles.amenityChip}>
                                <Text style={styles.amenityChipText}>
                                    Food available
                                </Text>
                            </View>
                        ) : null}
                    </View>

                    <View style={styles.footer}>
                        <View>
                            {startingPrice ? (
                                <Text style={styles.price}>
                                    {startingPrice.formatted}
                                    <Text style={styles.priceUnit}>
                                        {' '}
                                        / {startingPrice.unit}
                                    </Text>
                                </Text>
                            ) : (
                                <Text style={styles.priceUnavailable}>
                                    Price unavailable
                                </Text>
                            )}
                        </View>

                        {property.booking_eligible !== false ? (
                            <View style={styles.bookNowButton}>
                                <Text style={styles.bookNowButtonText}>
                                    Book Now
                                </Text>
                            </View>
                        ) : null}
                    </View>
                </View>
            </TouchableOpacity>
            <TouchableOpacity
                accessibilityLabel={
                    effectiveWishlisted
                        ? `Remove ${property.name} from wishlist`
                        : `Add ${property.name} to wishlist`
                }
                accessibilityRole="button"
                style={styles.wishlistButton}
                activeOpacity={0.8}
                onPress={() => {
                    setLocalWishlisted(!localWishlisted);
                    onToggleWishlist?.(property.id);
                }}
            >
                <Heart
                    size={16}
                    color={effectiveWishlisted ? Colors.rose : Colors.white}
                    fill={effectiveWishlisted ? Colors.rose : 'rgba(0, 0, 0, 0.35)'}
                />
            </TouchableOpacity>
        </View>
    );
});

const styles = StyleSheet.create({
    container: {
        backgroundColor: Colors.white,
        borderRadius: BorderRadius.xl,
        overflow: 'hidden',
        borderWidth: 1,
        borderColor: Colors.borderSubtle,
        marginBottom: Spacing.base,
        ...Shadows.card,
    },
    imageContainer: {
        height: PROPERTY_IMAGE_HEIGHT,
        backgroundColor: Colors.surfaceSubtle,
        position: 'relative',
    },
    image: {
        width: '100%',
        height: '100%',
    },
    imagePlaceholder: {
        width: '100%',
        height: '100%',
        alignItems: 'center',
        justifyContent: 'center',
    },
    verifiedBadge: {
        position: 'absolute',
        top: Spacing.md,
        left: Spacing.md,
        backgroundColor: Colors.successLight,
        paddingHorizontal: Spacing.sm,
        paddingVertical: 4,
        borderRadius: BorderRadius.full,
        flexDirection: 'row',
        alignItems: 'center',
    },
    badgeIcon: {
        marginRight: 4,
    },
    verifiedText: {
        color: Colors.successText,
        fontFamily: Typography.fontFamily.bodyBold,
        fontSize: 11,
    },
    ratingBadge: {
        position: 'absolute',
        top: Spacing.md,
        right: Spacing.md,
        backgroundColor: Colors.deepPlum,
        paddingHorizontal: Spacing.sm,
        paddingVertical: 4,
        borderRadius: BorderRadius.full,
        flexDirection: 'row',
        alignItems: 'center',
        ...Shadows.subtle,
    },
    ratingText: {
        color: Colors.white,
        fontFamily: Typography.fontFamily.bodyBold,
        fontSize: 11,
    },
    wishlistButton: {
        position: 'absolute',
        top: PROPERTY_IMAGE_HEIGHT - WISHLIST_BUTTON_SIZE - Spacing.sm,
        right: Spacing.sm,
        backgroundColor: 'rgba(38, 24, 36, 0.72)',
        width: WISHLIST_BUTTON_SIZE,
        height: WISHLIST_BUTTON_SIZE,
        borderRadius: BorderRadius.full,
        alignItems: 'center',
        justifyContent: 'center',
    },
    details: {
        padding: Spacing.base,
    },
    categoryLocalityRow: {
        flexDirection: 'row',
        justifyContent: 'space-between',
        alignItems: 'center',
        marginBottom: Spacing.xs,
    },
    localityRow: {
        flexDirection: 'row',
        alignItems: 'center',
    },
    locality: {
        fontFamily: Typography.fontFamily.bodyMedium,
        fontSize: 12,
        color: Colors.inkSecondary,
    },
    titleRatingRow: {
        flexDirection: 'row',
        alignItems: 'center',
        justifyContent: 'space-between',
        marginBottom: 6,
    },
    name: {
        fontFamily: Typography.fontFamily.heading,
        fontSize: 17,
        color: Colors.deepPlum,
        flex: 1,
        marginRight: 6,
    },
    reviewsCountText: {
        fontFamily: Typography.fontFamily.body,
        fontSize: 12,
        color: Colors.inkMuted,
    },
    amenityChipsRow: {
        flexDirection: 'row',
        flexWrap: 'wrap',
        gap: 6,
        marginBottom: Spacing.md,
    },
    amenityChip: {
        backgroundColor: Colors.surfaceSubtle,
        paddingHorizontal: 8,
        paddingVertical: 4,
        borderRadius: BorderRadius.sm,
        borderWidth: 1,
        borderColor: Colors.borderSubtle,
    },
    amenityChipText: {
        fontFamily: Typography.fontFamily.bodyMedium,
        fontSize: 11,
        color: Colors.inkSecondary,
    },
    footer: {
        flexDirection: 'row',
        justifyContent: 'space-between',
        alignItems: 'center',
        borderTopWidth: 1,
        borderTopColor: Colors.borderSubtle,
        paddingTop: Spacing.md,
    },
    priceLabel: {
        fontFamily: Typography.fontFamily.body,
        fontSize: 11,
        color: Colors.inkMuted,
        marginBottom: 1,
    },
    price: {
        fontFamily: Typography.fontFamily.heading,
        fontSize: 17,
        color: Colors.deepPlum,
    },
    priceUnit: {
        fontFamily: Typography.fontFamily.body,
        fontSize: 12,
        color: Colors.inkSecondary,
    },
    priceUnavailable: {
        color: Colors.inkMuted,
        fontFamily: Typography.fontFamily.bodyMedium,
        fontSize: 13,
    },
    bookNowButton: {
        backgroundColor: Colors.deepPlum,
        paddingHorizontal: Spacing.lg,
        paddingVertical: Spacing.sm,
        borderRadius: BorderRadius.pill,
        ...Shadows.subtle,
    },
    bookNowButtonText: {
        color: Colors.white,
        fontFamily: Typography.fontFamily.heading,
        fontSize: 13,
    },
});
